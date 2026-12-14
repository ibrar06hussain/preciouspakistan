<?php

namespace App\Modules\Media\Services;

/**
 * Pure-PHP qt-faststart implementation for MP4/MOV/M4V files.
 * Moves the `moov` index atom ahead of `mdat` (and shifts `stco`/`co64` chunk offsets)
 * so browsers start decoding & streaming from byte 0 without downloading the entire file first.
 */
final class Mp4FaststartService
{
    private const CONTAINER_BOXES = [
        'moov',
        'trak',
        'mdia',
        'minf',
        'stbl',
        'edts',
        'dinf',
        'udta',
        'meta',
    ];

    /**
     * Scan top-level MP4 boxes and report whether `moov` already appears before `mdat`.
     */
    public function isFaststart(string $filePath): bool
    {
        $boxes = $this->readTopLevelBoxes($filePath);
        if ($boxes === null) {
            return true;
        }

        $moovOffset = null;
        $mdatOffset = null;

        foreach ($boxes as $box) {
            if ($box['type'] === 'moov' && $moovOffset === null) {
                $moovOffset = $box['offset'];
            } elseif ($box['type'] === 'mdat' && $mdatOffset === null) {
                $mdatOffset = $box['offset'];
            }
        }

        if ($moovOffset === null || $mdatOffset === null) {
            return true;
        }

        return $moovOffset < $mdatOffset;
    }

    /**
     * Relocate `moov` before `mdat` inside `$filePath` atomically if needed.
     *
     * @return bool True if the file was rewritten; false if already faststart or unsupported.
     */
    public function optimizeInPlace(string $filePath): bool
    {
        if (! is_file($filePath) || $this->isFaststart($filePath)) {
            return false;
        }

        $tmpPath = $filePath.'.faststart.tmp';
        @unlink($tmpPath);

        if (! $this->relocateMoovToFront($filePath, $tmpPath)) {
            @unlink($tmpPath);

            return false;
        }

        if (! is_file($tmpPath) || filesize($tmpPath) === 0 || ! $this->isFaststart($tmpPath)) {
            @unlink($tmpPath);

            return false;
        }

        if (! @rename($tmpPath, $filePath)) {
            if (! @copy($tmpPath, $filePath)) {
                @unlink($tmpPath);

                return false;
            }
            @unlink($tmpPath);
        }

        return true;
    }

    /**
     * Copy `$inputPath` to `$outputPath` with `ftyp` first, patched `moov` second, and remaining boxes after.
     */
    public function relocateMoovToFront(string $inputPath, string $outputPath): bool
    {
        $boxes = $this->readTopLevelBoxes($inputPath);
        if ($boxes === null) {
            return false;
        }

        $ftypBox = null;
        $moovBox = null;
        $mdatBox = null;

        foreach ($boxes as $box) {
            if ($box['type'] === 'ftyp' && $ftypBox === null) {
                $ftypBox = $box;
            } elseif ($box['type'] === 'moov' && $moovBox === null) {
                $moovBox = $box;
            } elseif ($box['type'] === 'mdat' && $mdatBox === null) {
                $mdatBox = $box;
            }
        }

        if ($ftypBox === null || $moovBox === null || $mdatBox === null || $moovBox['offset'] < $mdatBox['offset']) {
            return false;
        }

        // Guard against unexpected huge moov boxes (> 32 MB) in memory.
        if ($moovBox['size'] > 32 * 1024 * 1024) {
            return false;
        }

        $in = @fopen($inputPath, 'rb');
        if ($in === false) {
            return false;
        }

        if (fseek($in, $moovBox['offset']) !== 0) {
            fclose($in);

            return false;
        }

        $moovBytes = $this->readExact($in, $moovBox['size']);
        if ($moovBytes === null || strlen($moovBytes) !== $moovBox['size']) {
            fclose($in);

            return false;
        }

        $afterFtypOffset = $ftypBox['size'];
        $moovShift = $moovBox['size'];

        if (! $this->patchChunkOffsets($moovBytes, 0, strlen($moovBytes), $afterFtypOffset, $moovBox['offset'], $moovShift)) {
            fclose($in);

            return false;
        }

        $out = @fopen($outputPath, 'wb');
        if ($out === false) {
            fclose($in);

            return false;
        }

        // 1. Write `ftyp` box first.
        $ok = $this->copyStreamRange($in, $out, $ftypBox['offset'], $ftypBox['size']);

        // 2. Write patched `moov` box immediately after `ftyp`.
        if ($ok) {
            $ok = $this->writeExact($out, $moovBytes);
        }

        // 3. Stream all other boxes (preserving order, e.g. uuid, free, mdat).
        if ($ok) {
            foreach ($boxes as $box) {
                if ($box === $ftypBox || $box === $moovBox) {
                    continue;
                }
                if (! $this->copyStreamRange($in, $out, $box['offset'], $box['size'])) {
                    $ok = false;
                    break;
                }
            }
        }

        fclose($in);
        fclose($out);

        return $ok;
    }

    /**
     * @return list<array{type: string, offset: int, size: int, header_size: int}>|null
     */
    public function readTopLevelBoxes(string $filePath): ?array
    {
        if (! is_file($filePath)) {
            return null;
        }

        $size = filesize($filePath);
        if ($size === false || $size < 16) {
            return null;
        }

        $fp = @fopen($filePath, 'rb');
        if ($fp === false) {
            return null;
        }

        $boxes = [];
        $pos = 0;

        while ($pos + 8 <= $size) {
            if (fseek($fp, $pos) !== 0) {
                fclose($fp);

                return null;
            }

            $hdr = fread($fp, 8);
            if ($hdr === false || strlen($hdr) < 8) {
                fclose($fp);

                return null;
            }

            /** @var array{len: int, type: string}|false $unpacked */
            $unpacked = unpack('Nlen/a4type', $hdr);
            if ($unpacked === false) {
                fclose($fp);

                return null;
            }

            $boxLen = $unpacked['len'];
            $boxType = $unpacked['type'];
            $headerSize = 8;

            if ($boxLen === 1) {
                $ext = fread($fp, 8);
                if ($ext === false || strlen($ext) < 8) {
                    fclose($fp);

                    return null;
                }
                /** @var array{len: int}|false $extUnpacked */
                $extUnpacked = unpack('Jlen', $ext);
                if ($extUnpacked === false) {
                    fclose($fp);

                    return null;
                }
                $boxLen = $extUnpacked['len'];
                $headerSize = 16;
            } elseif ($boxLen === 0) {
                $boxLen = $size - $pos;
            }

            if ($boxLen < $headerSize || $pos + $boxLen > $size) {
                fclose($fp);

                return null;
            }

            $boxes[] = [
                'type' => $boxType,
                'offset' => $pos,
                'size' => $boxLen,
                'header_size' => $headerSize,
            ];

            $pos += $boxLen;
        }

        fclose($fp);

        return $boxes !== [] ? $boxes : null;
    }

    private function patchChunkOffsets(
        string &$bytes,
        int $start,
        int $end,
        int $minOriginalOffset,
        int $maxOriginalOffset,
        int $delta,
    ): bool {
        $pos = $start;

        while ($pos + 8 <= $end) {
            /** @var array{len: int, type: string}|false $unpacked */
            $unpacked = unpack('Nlen/a4type', substr($bytes, $pos, 8));
            if ($unpacked === false) {
                return false;
            }

            $boxLen = $unpacked['len'];
            $boxType = $unpacked['type'];
            $headerSize = 8;

            if ($boxLen === 1) {
                if ($pos + 16 > $end) {
                    return false;
                }
                /** @var array{len: int}|false $extUnpacked */
                $extUnpacked = unpack('Jlen', substr($bytes, $pos + 8, 8));
                if ($extUnpacked === false) {
                    return false;
                }
                $boxLen = $extUnpacked['len'];
                $headerSize = 16;
            } elseif ($boxLen === 0) {
                $boxLen = $end - $pos;
            }

            if ($boxLen < $headerSize || $pos + $boxLen > $end) {
                return false;
            }

            $childStart = $pos + $headerSize;
            $childEnd = $pos + $boxLen;

            if (in_array($boxType, self::CONTAINER_BOXES, true)) {
                // `meta` is a FullBox with a 4-byte version/flags header before nested boxes.
                $containerInnerStart = $boxType === 'meta' ? $childStart + 4 : $childStart;
                if ($containerInnerStart <= $childEnd) {
                    if (! $this->patchChunkOffsets($bytes, $containerInnerStart, $childEnd, $minOriginalOffset, $maxOriginalOffset, $delta)) {
                        return false;
                    }
                }
            } elseif ($boxType === 'stco') {
                // FullBox: 4B version/flags + 4B entry_count + entry_count * 4B uint32 offsets
                if ($childStart + 8 > $childEnd) {
                    return false;
                }
                /** @var array{cnt: int}|false $cntArr */
                $cntArr = unpack('Ncnt', substr($bytes, $childStart + 4, 4));
                if ($cntArr === false) {
                    return false;
                }
                $count = $cntArr['cnt'];
                $tableStart = $childStart + 8;
                if ($tableStart + ($count * 4) > $childEnd) {
                    return false;
                }
                for ($i = 0; $i < $count; $i++) {
                    $offPos = $tableStart + ($i * 4);
                    /** @var array{val: int}|false $valArr */
                    $valArr = unpack('Nval', substr($bytes, $offPos, 4));
                    if ($valArr === false) {
                        return false;
                    }
                    $orig = $valArr['val'];
                    if ($orig >= $minOriginalOffset && $orig < $maxOriginalOffset) {
                        $patched = $orig + $delta;
                        if ($patched > 0xFFFFFFFF) {
                            return false;
                        }
                        $packed = pack('N', $patched);
                        for ($b = 0; $b < 4; $b++) {
                            $bytes[$offPos + $b] = $packed[$b];
                        }
                    }
                }
            } elseif ($boxType === 'co64') {
                // FullBox: 4B version/flags + 4B entry_count + entry_count * 8B uint64 offsets
                if ($childStart + 8 > $childEnd) {
                    return false;
                }
                /** @var array{cnt: int}|false $cntArr */
                $cntArr = unpack('Ncnt', substr($bytes, $childStart + 4, 4));
                if ($cntArr === false) {
                    return false;
                }
                $count = $cntArr['cnt'];
                $tableStart = $childStart + 8;
                if ($tableStart + ($count * 8) > $childEnd) {
                    return false;
                }
                for ($i = 0; $i < $count; $i++) {
                    $offPos = $tableStart + ($i * 8);
                    /** @var array{val: int}|false $valArr */
                    $valArr = unpack('Jval', substr($bytes, $offPos, 8));
                    if ($valArr === false) {
                        return false;
                    }
                    $orig = $valArr['val'];
                    if ($orig >= $minOriginalOffset && $orig < $maxOriginalOffset) {
                        $patched = $orig + $delta;
                        $packed = pack('J', $patched);
                        for ($b = 0; $b < 8; $b++) {
                            $bytes[$offPos + $b] = $packed[$b];
                        }
                    }
                }
            }

            $pos += $boxLen;
        }

        return true;
    }

    /**
     * @param  resource  $fp
     */
    private function readExact($fp, int $length): ?string
    {
        $buffer = '';
        while (strlen($buffer) < $length && ! feof($fp)) {
            $chunk = fread($fp, min(1048576, $length - strlen($buffer)));
            if ($chunk === false) {
                return null;
            }
            if ($chunk === '') {
                break;
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }

    /**
     * @param  resource  $fp
     */
    private function writeExact($fp, string $bytes): bool
    {
        $len = strlen($bytes);
        $writtenTotal = 0;
        while ($writtenTotal < $len) {
            $written = fwrite($fp, substr($bytes, $writtenTotal));
            if ($written === false || $written === 0) {
                return false;
            }
            $writtenTotal += $written;
        }

        return true;
    }

    /**
     * @param  resource  $in
     * @param  resource  $out
     */
    private function copyStreamRange($in, $out, int $offset, int $length): bool
    {
        if (fseek($in, $offset) !== 0) {
            return false;
        }

        $remaining = $length;
        while ($remaining > 0) {
            $chunk = fread($in, min(1048576, $remaining));
            if ($chunk === false || $chunk === '') {
                return false;
            }
            if (! $this->writeExact($out, $chunk)) {
                return false;
            }
            $remaining -= strlen($chunk);
        }

        return true;
    }
}
