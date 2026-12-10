<?php

namespace App\Support\Geo;

use RuntimeException;

/**
 * Minimal reader for the MaxMind DB (.mmdb) file format, used for the free
 * DB-IP "IP to City Lite" database. Read-only, no extensions required.
 *
 * Format specification: https://maxmind.github.io/MaxMind-DB/
 */
class MmdbReader
{
    private const METADATA_MARKER = "\xAB\xCD\xEFMaxMind.com";

    /** @var resource */
    private $fh;

    private int $nodeCount;

    private int $recordSize;

    private int $nodeBytes;

    private int $ipVersion;

    private int $dataStart;

    private ?int $ipv4Start = null;

    public array $metadata;

    public function __construct(string $path)
    {
        if (! is_readable($path)) {
            throw new RuntimeException("Database not readable: $path");
        }
        $this->fh = fopen($path, 'rb');
        $size = filesize($path);

        // The metadata block is at the end of the file, after the marker
        $tail = min($size, 128 * 1024);
        fseek($this->fh, $size - $tail);
        $buffer = fread($this->fh, $tail);
        $pos = strrpos($buffer, self::METADATA_MARKER);
        if ($pos === false) {
            throw new RuntimeException('Not a MaxMind DB file (metadata not found).');
        }
        $metaStart = $size - $tail + $pos + strlen(self::METADATA_MARKER);
        [$this->metadata] = $this->decode($metaStart, $metaStart);

        $this->nodeCount = (int) ($this->metadata['node_count'] ?? 0);
        $this->recordSize = (int) ($this->metadata['record_size'] ?? 0);
        $this->ipVersion = (int) ($this->metadata['ip_version'] ?? 0);
        if (! in_array($this->recordSize, [24, 28, 32], true) || $this->nodeCount < 1) {
            throw new RuntimeException('Unsupported MaxMind DB layout.');
        }
        $this->nodeBytes = intdiv($this->recordSize * 2, 8);
        $this->dataStart = $this->nodeCount * $this->nodeBytes + 16;
    }

    public function __destruct()
    {
        if (is_resource($this->fh)) {
            fclose($this->fh);
        }
    }

    /** The record stored for an IP address, or null when the address is not in the database. */
    public function get(string $ip): mixed
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }

        $bitCount = strlen($packed) * 8;
        if ($bitCount === 128 && $this->ipVersion === 4) {
            return null;
        }

        $node = ($bitCount === 32 && $this->ipVersion === 6) ? $this->ipv4StartNode() : 0;

        for ($i = 0; $i < $bitCount && $node < $this->nodeCount; $i++) {
            $bit = (ord($packed[$i >> 3]) >> (7 - ($i % 8))) & 1;
            $node = $this->readRecord($node, $bit);
        }

        if ($node <= $this->nodeCount) {
            return null; // empty record = not found
        }

        $offset = ($node - $this->nodeCount) - 16 + $this->dataStart;
        [$value] = $this->decode($offset, $this->dataStart);

        return $value;
    }

    private function ipv4StartNode(): int
    {
        if ($this->ipv4Start === null) {
            $node = 0;
            for ($i = 0; $i < 96 && $node < $this->nodeCount; $i++) {
                $node = $this->readRecord($node, 0);
            }
            $this->ipv4Start = $node;
        }

        return $this->ipv4Start;
    }

    private function readRecord(int $node, int $index): int
    {
        fseek($this->fh, $node * $this->nodeBytes);
        $b = fread($this->fh, $this->nodeBytes);

        return match ($this->recordSize) {
            24 => $index === 0
                ? (ord($b[0]) << 16) | (ord($b[1]) << 8) | ord($b[2])
                : (ord($b[3]) << 16) | (ord($b[4]) << 8) | ord($b[5]),
            28 => $index === 0
                ? ((ord($b[3]) & 0xF0) << 20) | (ord($b[0]) << 16) | (ord($b[1]) << 8) | ord($b[2])
                : ((ord($b[3]) & 0x0F) << 24) | (ord($b[4]) << 16) | (ord($b[5]) << 8) | ord($b[6]),
            default => $index === 0
                ? unpack('N', substr($b, 0, 4))[1]
                : unpack('N', substr($b, 4, 4))[1],
        };
    }

    private function bytes(int $offset, int $length): string
    {
        if ($length === 0) {
            return '';
        }
        fseek($this->fh, $offset);
        $data = fread($this->fh, $length);
        if ($data === false || strlen($data) !== $length) {
            throw new RuntimeException('Unexpected end of MaxMind DB file.');
        }

        return $data;
    }

    private function uint(string $bytes): int
    {
        $n = 0;
        foreach (str_split($bytes) as $c) {
            $n = ($n << 8) | ord($c);
        }

        return $n;
    }

    /**
     * Decode one value at $offset. $base is where pointers are counted from
     * (the data section, or the metadata block when reading metadata).
     *
     * @return array{0: mixed, 1: int} value and the offset just after it
     */
    private function decode(int $offset, int $base): array
    {
        $ctrl = ord($this->bytes($offset++, 1));
        $type = $ctrl >> 5;

        if ($type === 1) { // pointer
            $ss = ($ctrl >> 3) & 0x3;
            $vvv = $ctrl & 0x7;
            $extra = $this->bytes($offset, $ss + 1);
            $offset += $ss + 1;
            $target = match ($ss) {
                0 => ($vvv << 8) | $this->uint($extra),
                1 => (($vvv << 16) | $this->uint($extra)) + 2048,
                2 => (($vvv << 24) | $this->uint($extra)) + 526336,
                default => $this->uint($extra),
            };
            [$value] = $this->decode($base + $target, $base);

            return [$value, $offset];
        }

        if ($type === 0) { // extended type
            $type = 7 + ord($this->bytes($offset++, 1));
        }

        $size = $ctrl & 0x1F;
        if ($size >= 29) {
            $n = $size - 28;
            $extra = $this->uint($this->bytes($offset, $n));
            $offset += $n;
            $size = match ($n) {
                1 => 29 + $extra,
                2 => 285 + $extra,
                default => 65821 + $extra,
            };
        }

        switch ($type) {
            case 2: // UTF-8 string
                return [$this->bytes($offset, $size), $offset + $size];
            case 3: // double
                return [unpack('E', $this->bytes($offset, 8))[1], $offset + 8];
            case 4: // bytes
                return [$this->bytes($offset, $size), $offset + $size];
            case 5: case 6: case 9: case 10: // unsigned integers
                $raw = $this->bytes($offset, $size);

                return [$size > 7 ? (string) $this->uint(ltrim($raw, "\0")) : $this->uint($raw), $offset + $size];
            case 7: // map
                $map = [];
                for ($i = 0; $i < $size; $i++) {
                    [$key, $offset] = $this->decode($offset, $base);
                    [$map[$key], $offset] = $this->decode($offset, $base);
                }

                return [$map, $offset];
            case 8: // int32
                $raw = str_pad($this->bytes($offset, $size), 4, "\0", STR_PAD_LEFT);
                $v = unpack('N', $raw)[1];

                return [$v >= 0x80000000 ? $v - 0x100000000 : $v, $offset + $size];
            case 11: // array
                $list = [];
                for ($i = 0; $i < $size; $i++) {
                    [$list[], $offset] = $this->decode($offset, $base);
                }

                return [$list, $offset];
            case 14: // boolean (value is the size)
                return [$size !== 0, $offset];
            case 15: // float
                return [unpack('G', $this->bytes($offset, 4))[1], $offset + 4];
            default:
                throw new RuntimeException("Unknown MaxMind DB data type $type.");
        }
    }
}
