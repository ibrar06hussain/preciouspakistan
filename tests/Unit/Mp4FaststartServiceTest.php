<?php

namespace Tests\Unit;

use App\Modules\Media\Services\Mp4FaststartService;
use PHPUnit\Framework\TestCase;

class Mp4FaststartServiceTest extends TestCase
{
    private function box(string $type, string $payload): string
    {
        return pack('N', 8 + strlen($payload)).$type.$payload;
    }

    public function test_relocates_moov_before_mdat_and_shifts_stco_chunk_offsets(): void
    {
        $ftyp = $this->box('ftyp', 'isom'."\x00\x00\x02\x00".'isomiso2');
        $mdat = $this->box('mdat', str_repeat('A', 64));

        $originalMdatOffset = strlen($ftyp);
        $chunk1Original = $originalMdatOffset + 8;
        $chunk2Original = $originalMdatOffset + 32;

        // Build moov -> trak -> mdia -> minf -> stbl -> stco
        $stcoPayload = "\x00\x00\x00\x00".pack('N', 2).pack('N', $chunk1Original).pack('N', $chunk2Original);
        $stco = $this->box('stco', $stcoPayload);
        $stbl = $this->box('stbl', $stco);
        $minf = $this->box('minf', $stbl);
        $mdia = $this->box('mdia', $minf);
        $trak = $this->box('trak', $mdia);
        $moov = $this->box('moov', $trak);
        $moovSize = strlen($moov);

        $tmpFile = tempnam(sys_get_temp_dir(), 'mp4test_');
        $this->assertNotFalse($tmpFile);
        file_put_contents($tmpFile, $ftyp.$mdat.$moov);

        try {
            $service = new Mp4FaststartService;
            $this->assertFalse($service->isFaststart($tmpFile));

            $changed = $service->optimizeInPlace($tmpFile);
            $this->assertTrue($changed);
            $this->assertTrue($service->isFaststart($tmpFile));

            $boxes = $service->readTopLevelBoxes($tmpFile);
            $this->assertNotNull($boxes);
            $this->assertSame(['ftyp', 'moov', 'mdat'], array_column($boxes, 'type'));

            // Verify stco chunk offsets were shifted forward by exactly +$moovSize
            $raw = file_get_contents($tmpFile);
            $this->assertNotFalse($raw);
            $stcoPos = strpos($raw, 'stco');
            $this->assertNotFalse($stcoPos);

            $table = unpack('Ncnt/Nc1/Nc2', substr($raw, $stcoPos + 8, 12));
            $this->assertSame(2, $table['cnt']);
            $this->assertSame($chunk1Original + $moovSize, $table['c1']);
            $this->assertSame($chunk2Original + $moovSize, $table['c2']);
        } finally {
            @unlink($tmpFile);
            @unlink($tmpFile.'.faststart.tmp');
        }
    }
}
