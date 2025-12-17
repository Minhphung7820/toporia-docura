<?php

declare(strict_types=1);

namespace Toporia\Docura\Contracts;

/**
 * Interface for document exporters.
 *
 * Defines the contract for exporting data to various document formats.
 */
interface ExporterInterface
{
    /**
     * Export data to a document.
     *
     * @param mixed $data Data to export (array, collection, or iterable)
     * @param array $options Export options
     * @return string File path or content depending on options
     */
    public function export(mixed $data, array $options = []): string;

    /**
     * Export data and return raw content.
     *
     * @param mixed $data Data to export
     * @param array $options Export options
     * @return string Raw document content
     */
    public function raw(mixed $data, array $options = []): string;

    /**
     * Export data and stream to browser.
     *
     * @param mixed $data Data to export
     * @param string $filename Download filename
     * @param array $options Export options
     * @return void
     */
    public function download(mixed $data, string $filename, array $options = []): void;

    /**
     * Export data and store to disk.
     *
     * @param mixed $data Data to export
     * @param string $path Storage path
     * @param array $options Export options
     * @return string Full file path
     */
    public function store(mixed $data, string $path, array $options = []): string;

    /**
     * Queue the export for background processing.
     *
     * @param mixed $data Data to export
     * @param string $path Storage path
     * @param array $options Export options
     * @return string Job ID
     */
    public function queue(mixed $data, string $path, array $options = []): string;

    /**
     * Get supported export format.
     *
     * @return string Format identifier (pdf, xlsx, docx, csv, html)
     */
    public function getFormat(): string;

    /**
     * Get MIME type for the export format.
     *
     * @return string MIME type
     */
    public function getMimeType(): string;

    /**
     * Get file extension for the export format.
     *
     * @return string File extension without dot
     */
    public function getExtension(): string;
}
