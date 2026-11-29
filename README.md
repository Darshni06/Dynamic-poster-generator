# Dynamic Template-Based Poster Generator

Generates event posters from predefined templates, with no code and no design skills needed. Adding a template means adding a folder.

**Live:** https://dynamic-poster-generator-xfe1.onrender.com/ · **Case study:** https://darshni-portfolio.pages.dev/

## The problem
Faculty, students and event coordinators need posters quickly. Designing each by hand is slow and inconsistent, and coding a layout per poster doesn't scale.

## How it works
1. A designer lays out a poster in Figma.
2. A **Figma plugin** extracts the layout coordinates automatically.
3. The raw JSON is normalized into `form.json` (the input fields) and `layout.json` (where everything goes).
4. A **JSON-driven form** builds the UI dynamically, and a **GD-based engine** overlays text and images onto the PNG background.

## Key decisions
- **PHP GD rendering directly on PNG.** CSS positioning didn't match PDF output, html2canvas failed on large posters and domPDF destroyed image quality.
- **Folder-based templates**, so adding one never touches PHP.
- **Plugin-based extraction** instead of measuring layouts by hand.

## Results
- 15 templates, all rendering with accurate alignment
- Under 30 seconds per poster (estimated)
- Approx. 90% less design time (estimated)
- Designed to scale to 100+ templates with no additional code

## Tech
PHP, GD Library, JavaScript (Figma plugin), JSON, HTML, CSS, Render

## Run locally
```bash
git clone https://github.com/Darshni06/Dynamic-poster-generator
cd Dynamic-poster-generator
php -S localhost:8000
```
The PHP GD extension must be enabled.

## Limitations
The time figures are estimates, not measured benchmarks.
