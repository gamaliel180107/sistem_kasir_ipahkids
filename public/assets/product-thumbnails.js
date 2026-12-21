'use strict';

// Outlines are tied to the supplied product photos, so replacements retain their original pixels.
const productOutlines = {
  'ANK-DRS-01.jpg': { version: '1796982143', background: '#163d37', highlight: '#408473', outline: 'M122 37 Q144 52 178 38 L199 46 Q215 52 229 66 L203 101 L193 96 Q198 114 193 130 Q207 153 226 254 Q223 259 195 265 Q179 264 160 269 Q150 270 132 265 Q99 269 73 254 Q93 153 106 130 L105 97 L96 101 L71 66 Q87 49 106 44 Z' },
  'ANK-PIY-01.jpg': { version: '1796982141', background: '#d1ac7d', highlight: '#fce5bc', outline: 'M133 41 Q153 52 183 41 Q212 46 223 66 L262 187 L237 195 L218 147 L218 209 L142 210 L157 252 L132 268 L103 239 L78 247 L59 221 L39 151 L70 138 L78 91 Q86 63 99 54 Z' },
  'ANK-SET-01.jpg': { version: '1796982137', background: '#34362a', highlight: '#8a8557', outline: 'M125 41 Q148 52 175 41 Q204 49 236 75 L219 105 L204 99 L205 166 L98 166 L97 100 L84 107 L65 75 Q98 48 125 41 Z M110 172 Q148 179 191 172 Q205 193 213 253 L155 267 L147 247 L142 267 L87 252 Q91 211 110 172 Z' },
  'GMS-RAY-01.jpg': { version: '1796982135', background: '#48212d', highlight: '#95566d', outline: 'M135 30 Q149 36 166 30 L184 38 Q190 43 193 72 L202 142 Q201 148 186 149 L182 132 L194 269 L174 272 Q152 282 126 274 L105 269 L114 132 L111 149 Q99 149 98 142 L108 71 Q111 43 119 39 Z' },
  'KAO-CMB-01.jpg': { version: '1796983265', background: '#d2a575', highlight: '#f7dec0', outline: 'M116 8 Q151 18 182 8 L237 31 Q252 41 261 63 L283 115 Q257 131 230 136 L224 121 L230 286 Q218 292 151 293 Q85 292 71 286 L75 121 L69 136 Q43 133 17 115 L40 61 Q48 43 57 36 Z' },
  'KMJ-LIN-01.jpg': { version: '1796982141', background: '#c9a687', highlight: '#f8e3ce', outline: 'M129 30 L171 30 L184 45 Q206 52 225 61 L261 122 L224 150 L216 142 L218 256 Q196 275 175 276 L126 276 Q104 275 82 256 L84 143 L75 151 L38 122 L76 64 Q99 51 118 44 Z' },
  'SPR-160-MCR.jpg': { version: '1796982146', background: '#472e36', highlight: '#8b5a65', outline: 'M55 108 Q76 101 107 97 L187 79 Q208 80 239 101 Q249 107 243 124 L242 134 Q257 139 270 160 Q275 171 270 185 Q252 198 117 232 Q97 238 36 195 Q27 184 35 173 Q26 165 31 147 Q43 141 58 137 L54 124 L60 116 Z' },
  'SPR-180-KTJ.jpg': { version: '1796983276', background: '#2b3450', highlight: '#596a92', outline: 'M57 37 L185 19 Q211 31 232 46 Q236 55 230 65 L223 68 L237 77 Q271 84 284 117 L285 138 L277 151 Q293 178 289 203 Q286 222 270 230 L114 280 Q81 283 22 238 Q12 229 18 214 L20 202 L14 190 L17 174 L13 165 L12 152 L7 142 L9 129 L14 119 L10 109 L12 87 L29 79 L57 75 Q53 66 59 60 L56 54 Z' },
  'SPR-SGL-KRT.jpg': { version: '1796982148', background: '#422e25', highlight: '#8c654c', outline: 'M56 119 L126 81 Q132 78 145 81 L243 103 Q258 105 253 119 L251 126 L266 133 Q269 138 265 144 L269 158 L264 170 Q257 182 188 229 L184 237 L44 205 Q28 199 29 183 L34 167 L48 156 L42 150 L48 135 Z' }
};

const productPhotoSelector = '.master-thumb-cell .master-thumb-img, #catalog-grid .catalog-thumb img, .cart-product-photo img';

const showroom = new Image();
showroom.addEventListener('load', () => {
  for (const image of document.querySelectorAll(productPhotoSelector)) {
    if (image.complete) updateProductPhoto(image);
  }
});
showroom.src = '/assets/images/product-showroom.jpg';

const productBaselines = {
  'ANK-DRS-01.jpg': 270,
  'ANK-PIY-01.jpg': 268,
  'ANK-SET-01.jpg': 267,
  'GMS-RAY-01.jpg': 279,
  'KAO-CMB-01.jpg': 293,
  'KMJ-LIN-01.jpg': 276,
  'SPR-160-MCR.jpg': 235,
  'SPR-180-KTJ.jpg': 281,
  'SPR-SGL-KRT.jpg': 237
};


function updateProductPhoto(image) {
  const container = image.parentElement;
  const existing = container.querySelector('.product-photo-contrast');
  if (existing) existing.remove();
  image.classList.remove('product-photo-source', 'master-thumb-light-product');
  if (!image.naturalWidth || !image.naturalHeight) return;

  const url = new URL(image.currentSrc || image.src, location.href);
  const outline = productOutlines[url.pathname.split('/').pop()];
  if (!outline || url.searchParams.get('v') !== outline.version) {
    return;
  }

  const canvas = document.createElement('canvas');
  const context = canvas.getContext('2d');
  if (!context) return;
  canvas.width = canvas.height = 300;
  canvas.className = 'product-photo-contrast';
  canvas.style.backgroundColor = outline.background;
  canvas.setAttribute('role', 'img');
  canvas.setAttribute('aria-label', image.alt || 'Foto produk');

  const ready = showroom.complete && showroom.naturalWidth > 0;
  if (ready) {
    const side = Math.min(showroom.naturalWidth, showroom.naturalHeight);
    const left = (showroom.naturalWidth - side) / 2;
    const top = (showroom.naturalHeight - side) * 0.8;
    context.drawImage(showroom, left, top, side, side, 0, 0, 300, 300);
    canvas.style.backgroundColor = '#e7cdb4';
  } else {
    const gradient = context.createRadialGradient(106, 90, 15, 150, 150, 208);
    gradient.addColorStop(0, outline.highlight);
    gradient.addColorStop(1, outline.background);
    context.fillStyle = gradient;
    context.fillRect(0, 0, 300, 300);
  }

  const product = new Path2D(outline.outline);
  const scale = ready ? 0.84 : 1;
  const bottom = productBaselines[url.pathname.split('/').pop()] ?? 270;
  const x = (300 - 300 * scale) / 2 - (ready ? 3 : 0);
  const y = ready ? 252 - bottom * scale : 0;

  context.save();
  context.translate(x, y);
  context.scale(scale, scale);
  context.shadowColor = 'rgba(68, 43, 30, 0.50)';
  context.shadowBlur = 11;
  context.shadowOffsetY = 5;
  context.shadowOffsetX = 2;
  context.fillStyle = outline.background;
  context.fill(product);
  context.restore();

  context.save();
  context.translate(x, y);
  context.scale(scale, scale);
  context.clip(product);
  context.drawImage(image, 0, 0, 300, 300);
  context.restore();


  image.classList.add('product-photo-source');
  image.after(canvas);
}

document.addEventListener('load', event => {
  if (event.target instanceof HTMLImageElement && event.target.matches(productPhotoSelector)) {
    updateProductPhoto(event.target);
  }
}, true);

document.addEventListener('error', event => {
  if (!(event.target instanceof HTMLImageElement) || !event.target.matches(productPhotoSelector)) return;
  event.target.classList.remove('product-photo-source');
  event.target.parentElement.querySelector('.product-photo-contrast')?.remove();
}, true);

for (const image of document.querySelectorAll(productPhotoSelector)) {
  if (image.complete) updateProductPhoto(image);
}
