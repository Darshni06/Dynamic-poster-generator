// ============================================================
// JSON Layout Extractor - Fixed Version
// SELECT THE FRAME (artboard) before running, not individual layers
// ============================================================

figma.showUI(`<p style="font-family:sans-serif;padding:20px;">Generating JSON… Check Console.</p>`);

// ---- Helpers ----

function toHex(c) {
  var r = Math.round((c.r || 0) * 255).toString(16).padStart(2, '0');
  var g = Math.round((c.g || 0) * 255).toString(16).padStart(2, '0');
  var b = Math.round((c.b || 0) * 255).toString(16).padStart(2, '0');
  return "#" + r + g + b;
}

function getTextColor(node) {
  try {
    if (node.fills && node.fills.length > 0) {
      var fill = node.fills[0];
      if (fill.type === "SOLID" && fill.color) {
        return toHex(fill.color);
      }
    }
  } catch (e) {}
  return "#000000";
}

function getNodeType(node, forcedImageNames) {
  var name = node.name.trim().replace(/\s+/g, "_").toLowerCase();

  // Explicitly named image fields
  if (forcedImageNames.indexOf(name) !== -1) return "image";

  // Figma node type detection
  if (node.type === "TEXT") return "text";

  if (node.type === "RECTANGLE" || node.type === "FRAME" || node.type === "ELLIPSE") {
    // Check for image fill
    try {
      if (node.fills && node.fills.length > 0) {
        for (var i = 0; i < node.fills.length; i++) {
          if (node.fills[i].type === "IMAGE") return "image";
        }
      }
    } catch (e) {}
    // Rectangle/frame without image fill — treat as image placeholder
    return "image";
  }

  return "text";
}

// ---- Main Extraction ----

function extractFromFrame(frame) {
  // Frame origin in canvas space
  var frameX = frame.absoluteTransform[0][2];
  var frameY = frame.absoluteTransform[1][2];

  var canvasW = Math.round(frame.width);
  var canvasH = Math.round(frame.height);

  // Names that should always be image type
  var imageNames = [
    "logo1","logo2","logo3","logo4",
    "guest_1","guest_2","guest_3",
    "qr_code","speaker_photo","background","banner"
  ];

  var layout = {
    canvas: { width: canvasW, height: canvasH },
    elements: {}
  };

  var form = {
    template_name: frame.name,
    form_fields: []
  };

  var children = frame.children || [];

  children.forEach(function(node) {
    var rawName = node.name.trim();
    var name = rawName.replace(/\s+/g, "_").toLowerCase();

    // Position RELATIVE TO FRAME (correct coordinates)
    var x = Math.round(node.absoluteTransform[0][2] - frameX);
    var y = Math.round(node.absoluteTransform[1][2] - frameY);
    var w = Math.round(node.width);
    var h = Math.round(node.height);

    var type = getNodeType(node, imageNames);

    // ---- layout.json element ----
    var element = {
      type: type,
      position: {
        top: y,
        left: x
      },
      dimensions: {
        width: w,
        height: h
      }
    };

    if (type === "text") {
      var fontSize = 18;
      var fontWeight = "normal";
      var color = "#000000";

      try { fontSize = node.fontSize || 18; } catch(e) {}
      try { fontWeight = (node.fontWeight >= 600) ? "bold" : "normal"; } catch(e) {}
      try { color = getTextColor(node); } catch(e) {}

      element.style = {
        fontSize: fontSize,
        fontWeight: fontWeight,
        color: color,
        wordWrap: true
      };
    } else {
      element.style = {
        objectFit: "cover"
      };
    }

    layout.elements[name] = element;

    // ---- form.json field ----
    var label = rawName.replace(/_/g, " ").replace(/\b\w/g, function(c){ return c.toUpperCase(); });

    if (type === "image") {
      form.form_fields.push({
        name: name,
        label: label,
        type: "file",
        accept: "image/*",
        required: false,
        help_text: "Upload " + label + ". JPG/PNG, max 5MB"
      });
    } else {
      form.form_fields.push({
        name: name,
        label: label,
        type: "text",
        placeholder: "Enter " + label,
        required: false
      });
    }
  });

  return { layout: layout, form: form };
}

// ---- Run ----

var selected = figma.currentPage.selection;

if (!selected.length) {
  figma.closePlugin("❌ Select your FRAME (artboard) before running.");
} else {
  var target = selected[0];

  // If user selected the frame itself
  if (target.type === "FRAME" || target.type === "COMPONENT" || target.type === "GROUP") {
    var result = extractFromFrame(target);

    console.log("===== LAYOUT.JSON =====");
    console.log(JSON.stringify(result.layout, null, 2));

    console.log("===== FORM.JSON =====");
    console.log(JSON.stringify(result.form, null, 2));

    figma.closePlugin("✅ JSON printed in Console. Copy from DevTools.");

  } else {
    figma.closePlugin("❌ Please select the FRAME (artboard), not individual layers.");
  }
}