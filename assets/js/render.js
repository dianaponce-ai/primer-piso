/* Primer Piso — render sobre foto real: piso y pared del catálogo con la luz de cada hora */
export function crearRender(canvas, foto, zonas) {
  const gl = canvas.getContext('webgl', { antialias: true, preserveDrawingBuffer: true, premultipliedAlpha: false });
  if (!gl) return null;
  const aniso = gl.getExtension('EXT_texture_filter_anisotropic');

  const vs = `attribute vec2 p; varying vec2 uv; uniform vec4 uCrop; void main(){ uv = uCrop.xy + vec2(p.x * .5 + .5, .5 - p.y * .5) * uCrop.zw; gl_Position = vec4(p, 0., 1.); }`;
  const fs = `precision highp float;
varying vec2 uv;
uniform sampler2D uFoto, uMasc, uLuz, uPiso, uPared;
uniform mat3 uHf, uHw;
uniform vec2 uRf, uRw;
uniform float uP, uW, uNoche, uExpo, uDorado;
uniform vec3 uTinte, uCielo;
uniform vec2 uLamp;
vec2 proy(mat3 H, vec2 q){ vec3 r = H * vec3(q, 1.); return r.xy / r.z; }
void main(){
  vec3 f = texture2D(uFoto, uv).rgb;
  vec4 m = texture2D(uMasc, uv);
  vec4 l = texture2D(uLuz, uv);
  vec3 c = f;
  if (m.r > .002 && uP > .5) {
    vec3 t = texture2D(uPiso, proy(uHf, uv) * uRf).rgb;
    vec3 n = t * clamp(l.r * 2., .35, 1.9);
    c = mix(c, n, m.r);
  }
  if (m.g > .002 && uW > .5) {
    vec3 t = texture2D(uPared, proy(uHw, uv) * uRw).rgb;
    vec3 n = t * clamp(l.g * 2., .35, 1.8);
    c = mix(c, n, m.g);
  }
  // Luz de la hora
  vec3 dorado = c * vec3(1.12, .98, .80);
  c = mix(c, dorado, uDorado);
  c *= uTinte * uExpo;
  // Noche: ventana oscura y luz cálida interior
  vec3 noche = c * vec3(.62, .50, .36) * (.68 + .42 * smoothstep(1.1, .2, distance(uv, uLamp)));
  c = mix(c, noche, uNoche * (1. - m.b));
  vec3 vent = mix(f, uCielo + f * .08, uNoche);
  c = mix(c, vent * uTinte, m.b * uNoche);
  gl_FragColor = vec4(clamp(c, 0., 1.), 1.);
}`;
  const sh = (t, s) => { const o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); if (!gl.getShaderParameter(o, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(o)); return o; };
  const pr = gl.createProgram();
  gl.attachShader(pr, sh(gl.VERTEX_SHADER, vs)); gl.attachShader(pr, sh(gl.FRAGMENT_SHADER, fs)); gl.linkProgram(pr); gl.useProgram(pr);
  const buf = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, buf);
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
  const ap = gl.getAttribLocation(pr, 'p'); gl.enableVertexAttribArray(ap); gl.vertexAttribPointer(ap, 2, gl.FLOAT, false, 0, 0);
  const U = n => gl.getUniformLocation(pr, n);

  const tex = (unit, src, repetir) => {
    const t = gl.createTexture(); gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, t);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, src);
    if (repetir) {
      gl.generateMipmap(gl.TEXTURE_2D);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.MIRRORED_REPEAT); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.MIRRORED_REPEAT);
      if (aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, Math.min(8, gl.getParameter(aniso.MAX_TEXTURE_MAX_ANISOTROPY_EXT)));
    } else {
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    }
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    return t;
  };
  const W = foto.naturalWidth, H = foto.naturalHeight;
  const lienzo = (w, h) => { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; };

  // Máscaras: r piso, g pared, b ventana
  const mc = lienzo(1024, Math.round(1024 * H / W)), mg = mc.getContext('2d');
  const poli = (pts, col) => { mg.fillStyle = col; mg.beginPath(); pts.forEach(([x, y], i) => i ? mg.lineTo(x * mc.width, y * mc.height) : mg.moveTo(x * mc.width, y * mc.height)); mg.closePath(); mg.fill(); };
  mg.globalCompositeOperation = 'lighter';
  poli(zonas.piso, '#f00'); poli(zonas.pared, '#0f0');
  mg.globalCompositeOperation = 'destination-out';
  (zonas.fuera || []).forEach(z => poli(z, '#000'));
  poli(zonas.ventana, '#000');
  mg.globalCompositeOperation = 'lighter'; poli(zonas.ventana, '#00f');
  mg.globalCompositeOperation = 'source-over';

  // Luz de cada superficie: luminancia de la foto, suavizada dentro de su zona
  const lw = 220, lh = Math.round(lw * H / W);
  const fc = lienzo(lw, lh), fg = fc.getContext('2d'); fg.drawImage(foto, 0, 0, lw, lh);
  const kc = lienzo(lw, lh), kg = kc.getContext('2d'); kg.drawImage(mc, 0, 0, lw, lh);
  const px = fg.getImageData(0, 0, lw, lh).data, mk = kg.getImageData(0, 0, lw, lh).data;
  const N = lw * lh;
  const caja = (a, r) => { // desenfoque de caja separable
    const b = new Float32Array(N);
    for (let y = 0; y < lh; y++) { let s = 0; for (let x = -r; x < lw + r; x++) { const xi = Math.min(lw - 1, Math.max(0, x)); s += a[y * lw + xi]; if (x - 2 * r - 1 >= -r) { const xo = Math.min(lw - 1, Math.max(0, x - 2 * r - 1)); s -= a[y * lw + xo]; } const xc = x - r; if (xc >= 0 && xc < lw) b[y * lw + xc] = s / (2 * r + 1); } }
    const c = new Float32Array(N);
    for (let x = 0; x < lw; x++) { let s = 0; for (let y = -r; y < lh + r; y++) { const yi = Math.min(lh - 1, Math.max(0, y)); s += b[yi * lw + x]; if (y - 2 * r - 1 >= -r) { const yo = Math.min(lh - 1, Math.max(0, y - 2 * r - 1)); s -= b[yo * lw + x]; } const yc = y - r; if (yc >= 0 && yc < lh) c[yc * lw + x] = s / (2 * r + 1); } }
    return c;
  };
  const sombra = canal => {
    const lv = new Float32Array(N), mv = new Float32Array(N);
    let suma = 0, peso = 0;
    for (let i = 0; i < N; i++) {
      const w = mk[i * 4 + canal] / 255, L = (.299 * px[i * 4] + .587 * px[i * 4 + 1] + .114 * px[i * 4 + 2]) / 255;
      lv[i] = L * w; mv[i] = w; suma += L * w; peso += w;
    }
    const prom = suma / Math.max(peso, 1e-3);
    let a = lv, b = mv; for (let k = 0; k < 2; k++) { a = caja(a, 4); b = caja(b, 4); }
    const out = new Float32Array(N);
    for (let i = 0; i < N; i++) out[i] = b[i] > .02 ? (a[i] / b[i]) / prom : 1;
    return out;
  };
  const sP = sombra(0), sW = sombra(1);
  const lc = lienzo(lw, lh), lg = lc.getContext('2d'), li = lg.createImageData(lw, lh);
  for (let i = 0; i < N; i++) { li.data[i * 4] = Math.min(255, sP[i] * 127.5); li.data[i * 4 + 1] = Math.min(255, sW[i] * 127.5); li.data[i * 4 + 3] = 255; }
  lg.putImageData(li, 0, 0);

  gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false);
  tex(0, foto); tex(1, mc); tex(2, lc);
  gl.uniform1i(U('uFoto'), 0); gl.uniform1i(U('uMasc'), 1); gl.uniform1i(U('uLuz'), 2); gl.uniform1i(U('uPiso'), 3); gl.uniform1i(U('uPared'), 4);

  // Homografías: cuadrado unidad → puntos de la foto, invertidas
  const homo = q => {
    const [[x0, y0], [x1, y1], [x2, y2], [x3, y3]] = q;
    const dx1 = x1 - x2, dx2 = x3 - x2, dy1 = y1 - y2, dy2 = y3 - y2, sx = x0 - x1 + x2 - x3, sy = y0 - y1 + y2 - y3;
    const d = dx1 * dy2 - dx2 * dy1, g = (sx * dy2 - dx2 * sy) / d, h = (dx1 * sy - sx * dy1) / d;
    const a = x1 - x0 + g * x1, b = x3 - x0 + h * x3, c = x0, dd = y1 - y0 + g * y1, e = y3 - y0 + h * y3, f = y0;
    const M = [a, b, c, dd, e, f, g, h, 1];
    const [m0, m1, m2, m3, m4, m5, m6, m7, m8] = M;
    const A = m4 * m8 - m5 * m7, B = m2 * m7 - m1 * m8, C = m1 * m5 - m2 * m4, D = m5 * m6 - m3 * m8, E = m0 * m8 - m2 * m6, F = m2 * m3 - m0 * m5, G = m3 * m7 - m4 * m6, Hh = m1 * m6 - m0 * m7, I = m0 * m4 - m1 * m3;
    return new Float32Array([A, D, G, B, E, Hh, C, F, I]); // column-major
  };
  gl.uniformMatrix3fv(U('uHf'), false, homo(zonas.planoPiso));
  gl.uniformMatrix3fv(U('uHw'), false, homo(zonas.planoPared));
  gl.uniform4fv(U('uCrop'), zonas.recorte || [0, 0, 1, 1]);
  gl.uniform2fv(U('uLamp'), zonas.lampara || [.5, .5]);
  gl.uniform2fv(U('uRf'), zonas.repPiso); gl.uniform2fv(U('uRw'), zonas.repPared);

  const est = { p: 0, w: 0, h: 16 };
  const cuadrada = img => { const c = lienzo(1024, 1024); c.getContext('2d').drawImage(img, 0, 0, 1024, 1024); return c; };
  const lerp = (a, b, t) => a + (b - a) * t;
  const mezcla = (a, b, t) => a.map((v, i) => lerp(v, b[i], t));
  const luz = h => {
    const dia = Math.max(0, Math.sin(Math.PI * (h - 6.5) / 13));
    const noche = h >= 19.2 ? Math.min(1, (h - 19.2) / 1.3) : h <= 7.4 ? (7.4 - h) / .4 : 0;
    const dorado = h > 14 ? Math.min(1, (h - 14) / 4.5) * (1 - noche) : h < 9.5 ? (9.5 - h) / 2.5 * .35 : 0;
    const tinte = h < 11 ? mezcla([.96, .99, 1.04], [1, 1, 1], (h - 7) / 4) : h > 17.5 ? mezcla([1, 1, 1], [1.04, .9, .78], Math.min(1, (h - 17.5) / 2)) : [1, 1, 1];
    gl.uniform1f(U('uNoche'), noche);
    gl.uniform1f(U('uDorado'), dorado * .8);
    gl.uniform1f(U('uExpo'), lerp(.82, 1.04, Math.pow(dia, .6)) * lerp(1, .9, noche));
    gl.uniform3fv(U('uTinte'), tinte);
    gl.uniform3fv(U('uCielo'), [.05, .08, .16]);
  };
  const dibujar = () => {
    const r = Math.min(devicePixelRatio || 1, 2), w = Math.round(canvas.clientWidth * r), hh = Math.round(canvas.clientHeight * r);
    if (!w || !hh) return;
    if (canvas.width !== w || canvas.height !== hh) { canvas.width = w; canvas.height = hh; }
    gl.viewport(0, 0, w, hh);
    gl.uniform1f(U('uP'), est.p); gl.uniform1f(U('uW'), est.w);
    luz(est.h);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
  };
  const cargar = url => new Promise(res => { const i = new Image(); i.crossOrigin = 'anonymous'; i.onload = () => res(i); i.onerror = () => res(null); i.src = url; });
  return {
    dibujar,
    async piso(url) { const i = await cargar(url); if (i) { tex(3, cuadrada(i), true); est.p = 1; } dibujar(); },
    async pared(url) { const i = await cargar(url); if (i) { tex(4, cuadrada(i), true); est.w = 1; } dibujar(); },
    hora(h) { est.h = h; dibujar(); },
    quitar(s) { est[s] = 0; dibujar(); },
  };
}

// Foto del ambiente: living blanco con piso de madera clara (1200 × 1560). Coordenadas relativas a la foto.
const Y = v => v / 1300, X = v => v / 1000;
const P = pts => pts.map(([x, y]) => [X(x), Y(y)]);
export const ZONAS = {
  ancho: 1200, alto: 1560,
  recorte: [0, .16, 1, .84],
  piso: P([[495, 782], [1000, 805], [1000, 1300], [0, 1300], [0, 995], [160, 992], [160, 940], [270, 938], [285, 900], [495, 782]]),
  pared: P([[0, 95], [312, 272], [316, 655], [250, 646], [140, 640], [120, 612], [60, 612], [0, 620]]),
  fuera: [
    P([[480, 796], [870, 795], [892, 916], [345, 909]]),
    P([[88, 260], [192, 298], [192, 566], [88, 557]]),
  ],
  ventana: P([[700, 330], [860, 330], [860, 600], [700, 600]]),
  lampara: [X(380), Y(520)],
  planoPiso: P([[316, 775], [1000, 808], [1144, 988], [0, 933]]),
  planoPared: P([[0, 95], [312, 272], [316, 775], [0, 933]]),
  repPiso: [5, 2.8],
  repPared: [3.6, 2.4],
};
