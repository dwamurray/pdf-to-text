# PDF to Text Converter

A simple web form for uploading PDF files and converting them to plain text files for download.

## Features
- Drag-and-drop or click-to-upload interface (using Dropzone.js)
- Server-side text extraction with `prinsfrank/pdfparser`, falling back to Poppler's `pdftotext` if the PHP parser fails
- Downloadable `.txt` files
- Supports multiple files
- Basic file size and type validation

## Requirements
- PHP 8.2+
- Composer
- A web server (Apache, Nginx, or PHP built-in server)
- **Optional but recommended:** `pdftotext` (from Poppler) for better compatibility with difficult PDFs
  - Ubuntu/Debian: `sudo apt install poppler-utils`
  - macOS: `brew install poppler`
  - Windows: download from [Poppler for Windows](https://github.com/oschwartz10612/poppler-windows/releases) and add to PATH

## Setup

1. Clone this repository
2. Install dependencies:
   ```bash
   composer install
   ```
3. Make sure the `uploads/` and `outputs/` directories are writable by the web server:
   ```bash
   mkdir -p uploads outputs
   chmod 755 uploads outputs
   ```
4. (Optional) Install `pdftotext` for fallback support on tricky PDFs.
5. Serve the project. For local testing:
   ```bash
   php -S localhost:8000
   ```
6. Open http://localhost:8000 in your browser

## Notes
- This extracts text from digital (text-based) PDFs. Scanned/image-only PDFs will return an empty result (OCR is not included).
- Uploaded PDFs are deleted after processing. Text files remain in `outputs/` until you clean them up.
- For production, add authentication, rate limiting, and better security.

## License
MIT