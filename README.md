# Dynamic Poster Generator

A web application that creates professional event posters in minutes using template-driven design.

## What It Does

Select a template, fill out a simple form, and generate print-ready posters automatically. No design skills required.

## Key Features

- **15 Pre-designed Templates** for various event types
- **Simple Form Interface** - just fill in event details
- **High-Quality Output** - 300 DPI print-ready PNG and PDF
- **Fast Generation** - posters ready in 3-5 minutes
- **No Design Skills Needed** - anyone can use it

## Technology

- **Backend:** PHP with Browsershot for rendering
- **Output:** PNG (high-res) and PDF (A4 format)
- **Configuration:** JSON-based templates (no database needed)
- **Deployment:** Docker for easy setup

## Quick Start

### Using Docker (Recommended)

```bash
# 1. Install Docker Desktop from docker.com

# 2. Clone and run
git clone https://github.com/yourusername/poster-generator.git
cd poster-generator
docker-compose up -d --build

# 3. Open browser
http://localhost:8080
```

## How to Use

1. Select a template from the dropdown
2. Fill in the form with your event details
3. Upload images where needed
4. Click "Generate Poster"
5. Download PNG or convert to PDF

## Adding New Templates

Create a folder in `templates/` with three files:

1. **template_name.png** - Your background design (565x842px)
2. **form.json** - Define what fields the user fills in
3. **layout.json** - Define where content appears on the poster

No code changes needed - templates are pure configuration.

## System Requirements

- PHP 7.4+
- Node.js 14+
- Chrome/Chromium browser
- 2GB RAM minimum

Or just use Docker and forget about dependencies.

## Project Structure

```
├── index.php              # Main interface
├── generate.php           # Poster generation engine
├── convert_to_pdf.php     # PDF conversion
├── templates/             # 15 templates with JSON configs
├── uploads/               # Temporary file storage
└── output/                # Generated posters
```

## Impact

- **95% time reduction** - from 2-4 hours to 3-5 minutes per poster
- **Zero training required** - intuitive form-based interface
- **Brand consistency** - all outputs follow template guidelines
- **Scalable** - create unlimited posters without additional resources

## License

MIT License - free to use and modify.

