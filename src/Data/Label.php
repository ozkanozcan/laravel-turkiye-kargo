<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

/** A shipping label. */
final class Label
{
    /** @param string $content the file content (binary) */
    public function __construct(
        public readonly LabelFormat $format,
        public readonly string $content,
    ) {
    }

    /** The content is left out of dumps. */
    public function __debugInfo(): array
    {
        return ['format' => $this->format, 'bytes' => strlen($this->content)];
    }
}
