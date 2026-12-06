/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/*
 * Reflets du bandeau de titre (LOOKWATTANDSEA_BANDEAU_TITRE = mer ou piscine) : les caustiques de la lumière qui
 * traverse une surface d'eau agitée et se concentre sur le fond, calculées dans un <canvas> WebGL, sans image.
 *
 * Optique simplifiée, comme une piscine vue de dessus :
 * - la surface est une somme de houles (sinusoïdes de directions, longueurs et vitesses différentes) ;
 * - chaque point de la surface envoie sa lumière sur le fond, déviée selon la pente de l'eau (réfraction) ;
 * - un maillage de la surface est projeté ainsi sur le fond ; chaque triangle garde la même quantité de lumière,
 *   donc il brille d'autant plus qu'il est resserré (1 / déterminant de la jacobienne, calculé exactement à partir
 *   des dérivées secondes des houles) ; les triangles s'additionnent (mélange additif).
 * Les plis du maillage donnent les lignes fines et les nœuds très lumineux là où elles se croisent.
 * Un second passage retire le niveau moyen : seules les lignes restent.
 *
 * Deux fonds, choisis par le CSS du module (variable --lwsmer) :
 * - 1, mer : le canvas ne contient que la lumière, fondue en blanc pâle dans le bleu du bandeau (CSS) ;
 * - 2, piscine : le canvas peint aussi le fond, une mosaïque turquoise vue à travers l'eau (joints ondulés par
 *   la réfraction) et éclairée par les caustiques (couleur du carreau × lumière reçue) ;
 * - 3, sable : même chose sur un sable blanc ridé par le courant (rides sinueuses, pente douce face au courant,
 *   raide derrière, éclairées de biais), sous une eau de lagon assez profonde pour que le texte blanc reste lisible.
 *
 * Rendu à demi-résolution pour la mer (flou doux), pleine pour la piscine et le sable (détails nets). Une image fixe si le
 * système demande moins d'animations ; arrêt quand le bandeau sort de l'écran. Sans WebGL : le dégradé du CSS.
 */
(function () {
	'use strict';

	var MODES = {
		//      pixels calculés par px CSS, maille (px calculés), lumière par unité d'intensité
		'1': {resolution: 0.5, maille: 1, gain: 0.32},
		'2': {resolution: 1, maille: 2, gain: 0.26},
		'3': {resolution: 1, maille: 2, gain: 0.27, lumiere: [0.95, 0.93, 0.80], lointain: 0.45}
	};
	var VITESSE = 1.2;		// facteur sur la vitesse des houles : < 1 = plus calme
	var FOCALE = 1.6;		// profondeur relative du fond : > 1 = les rayons se croisent (lignes nettes)
	var SEUIL = 0.85;		// intensité retirée partout : ce qui reste, ce sont les lignes
	var IMAGES_SEC = 30;
	var TAILLE = 0.5;		// facteur sur les longueurs d'onde : cellules d'environ 90 px, à l'échelle du bandeau
	var CARREAU = 22;		// piscine : côté d'un carreau de mosaïque, en px CSS
	var REFRACTION = 0.3;	// piscine, sable : déplacement apparent du fond, en part du déplacement de la lumière
	var RIDES = 64;			// sable : écart entre deux crêtes, en px CSS

	// Houles : longueur d'onde (px CSS), direction (degrés), cambrure relative. Directions et longueurs sans
	// rapport simple, pour que le motif ne se répète pas.
	var HOULES = [
		[210, 12, 1.0], [163, 71, 0.9], [131, 133, 0.85], [117, 197, 0.8],
		[97, 251, 0.7], [83, 312, 0.6], [69, 38, 0.5], [57, 166, 0.4]
	];
	var N = HOULES.length;

	// Pente (g) de la surface au point a, commune aux deux shaders
	var PENTE = [
		'uniform float t;',
		'uniform vec4 houles[' + N + '];',	// vecteur d'onde (kx, ky), amplitude, pulsation
		'vec2 pente(vec2 a) {',
		'	vec2 g = vec2(0.0);',
		'	for (int i = 0; i < ' + N + '; i++) {',
		'		vec4 o = houles[i];',
		'		g += o.z * cos(dot(o.xy, a) - o.w * t) * o.xy;',
		'	}',
		'	return g;',
		'}'
	].join('\n');

	var VERTEX = [
		'attribute vec2 a;',			// point de la surface, en pixels calculés
		'uniform vec2 taille;',
		'uniform float prof;',
		PENTE,
		'varying float lum;',
		'void main() {',
		'	vec3 h = vec3(0.0);',		// dérivées secondes : xx, xy, yy
		'	for (int i = 0; i < ' + N + '; i++) {',
		'		vec4 o = houles[i];',
		'		h -= o.z * sin(dot(o.xy, a) - o.w * t) * vec3(o.x * o.x, o.x * o.y, o.y * o.y);',
		'	}',
		'	vec2 q = a - prof * pente(a);',	// point du fond où arrive la lumière
		'	float det = (1.0 - prof * h.x) * (1.0 - prof * h.z) - prof * prof * h.y * h.y;',
		'	lum = min(1.0 / max(abs(det), 0.001), 40.0);',
		'	gl_Position = vec4(q / taille * 2.0 - 1.0, 0.0, 1.0);',
		'}'
	].join('\n');
	var FRAGMENT = [
		'precision mediump float;',
		'uniform float gain;',
		'uniform float hauteur;',	// px calculés
		'uniform float lointain;',	// part de la lumière perdue en haut du bandeau (le fond s'éloigne)
		'varying float lum;',
		'void main() {',
		'	float l = lum * gain * (1.0 - lointain * gl_FragCoord.y / hauteur);',
		'	gl_FragColor = vec4(l, l, l, l);',
		'}'
	].join('\n');
	// Second passage : un aplat retranché à ce qui est déjà dessiné
	var VERTEX_PLAT = 'attribute vec2 a; void main() { gl_Position = vec4(a, 0.0, 1.0); }';
	var FRAGMENT_PLAT = 'precision mediump float; uniform float v; void main() { gl_FragColor = vec4(v); }';
	// Piscine, troisième passage : la mosaïque, multipliée par la lumière déjà dessinée (mélange ONE, SRC_COLOR :
	// résultat = carreau + carreau × lumière)
	var FRAGMENT_MOSAIQUE = [
		'#ifdef GL_FRAGMENT_PRECISION_HIGH',
		'precision highp float;',
		'#else',
		'precision mediump float;',
		'#endif',
		'uniform vec2 taille;',
		'uniform float prof;',
		'uniform float res;',		// pixels calculés par px CSS
		'float carreau = ' + CARREAU.toFixed(1) + ' * res;',
		PENTE,
		'float hasard(vec2 c) { return fract(sin(dot(c, vec2(127.1, 311.7))) * 43758.5453); }',
		'void main() {',
		'	vec2 p = gl_FragCoord.xy + ' + REFRACTION.toFixed(2) + ' * prof * pente(gl_FragCoord.xy);',
		'	vec2 c = floor(p / carreau), f = fract(p / carreau);',
		'	float r = hasard(c);',
		// Trois teintes de turquoise, quelques carreaux plus clairs ou plus foncés
		'	vec3 coul = mix(vec3(0.050, 0.475, 0.580), vec3(0.075, 0.525, 0.620), step(0.45, r));',
		'	coul = mix(coul, vec3(0.040, 0.430, 0.540), step(0.86, r));',
		'	coul = mix(coul, vec3(0.110, 0.580, 0.660), step(0.96, r));',
		'	coul *= 0.96 + 0.08 * hasard(c + 17.0);',
		// Joint clair, bord du carreau légèrement assombri (arrondi de l'émail)
		'	vec2 d = min(f, 1.0 - f) * carreau;',
		'	float bord = min(d.x, d.y);',
		'	coul *= 0.90 + 0.10 * smoothstep(1.0, 3.5, bord);',
		'	coul = mix(vec3(0.27, 0.60, 0.67), coul, smoothstep(0.6, 1.4, bord));',
		// Plus clair vers la surface (haut du bandeau)
		'	coul *= 0.86 + 0.20 * gl_FragCoord.y / taille.y;',
		'	gl_FragColor = vec4(coul, 1.0);',
		'}'
	].join('\n');
	// Sable, troisième passage : même mélange que la mosaïque
	var FRAGMENT_SABLE = [
		'#ifdef GL_FRAGMENT_PRECISION_HIGH',
		'precision highp float;',
		'#else',
		'precision mediump float;',
		'#endif',
		'uniform vec2 taille;',
		'uniform float prof;',
		'uniform float res;',
		PENTE,
		'float hasard(vec2 c) { return fract(sin(dot(c, vec2(127.1, 311.7))) * 43758.5453); }',
		'float bruit(vec2 x) {',		// bruit de valeur lissé, entre 0 et 1
		'	vec2 i = floor(x), f = fract(x);',
		'	f = f * f * (3.0 - 2.0 * f);',
		'	return mix(mix(hasard(i), hasard(i + vec2(1.0, 0.0)), f.x),',
		'		mix(hasard(i + vec2(0.0, 1.0)), hasard(i + vec2(1.0, 1.0)), f.x), f.y);',
		'}',
		// Hauteur des rides en q (px CSS) : crêtes presque verticales, sinueuses, d'amplitude inégale
		'float rides(vec2 q) {',
		'	vec2 r = vec2(0.96 * q.x + 0.28 * q.y, -0.28 * q.x + 0.96 * q.y);',
		'	float ph = r.x / ' + RIDES.toFixed(1) + ' + 1.6 * bruit(r * 0.005) + 0.45 * sin(r.y * 0.012 + 2.5 * bruit(r * 0.004))',
		'		+ 0.22 * bruit(r * 0.03);',
		// Profil dissymétrique mais arrondi : crête douce, pente plus raide côté aval
		'	float a = 6.2831 * ph;',
		'	float h = 0.5 + 0.5 * sin(a + 0.55 * sin(a));',
		'	return h * (0.55 + 0.45 * bruit(r * 0.012 + 5.0));',
		'}',
		'void main() {',
		'	vec2 p = gl_FragCoord.xy + ' + REFRACTION.toFixed(2) + ' * prof * pente(gl_FragCoord.xy);',
		'	vec2 q = p / res;',
		// Relief éclairé de biais, depuis le haut à gauche
		'	float gx = rides(q + vec2(1.0, 0.0)) - rides(q - vec2(1.0, 0.0));',
		'	float gy = rides(q + vec2(0.0, 1.0)) - rides(q - vec2(0.0, 1.0));',
		'	float l = 1.0 + 1.7 * dot(vec2(gx, gy), normalize(vec2(-0.8, 0.6)));',
		// Grain du sable, quelques taches plus sombres
		'	l *= 0.96 + 0.08 * hasard(floor(q));',
		'	l *= 0.93 + 0.07 * bruit(q * 0.02 + 9.0);',
		// Sable clair vu à travers l'eau, comme une photo prise sous la surface : beige chaud au premier plan (bas),
		// vert d'eau puis turquoise au loin (haut), aux limites un peu irrégulières
		'	vec2 u = gl_FragCoord.xy / taille;',
		'	float loin = smoothstep(0.0, 1.15, u.y + 0.18 * (bruit(q * 0.006 + 3.0) - 0.5));',
		'	vec3 sable = vec3(0.57, 0.56, 0.47);',
		'	vec3 vert = vec3(0.27, 0.52, 0.46);',
		'	vec3 turquoise = vec3(0.06, 0.50, 0.55);',
		'	vec3 eau = loin < 0.5 ? mix(sable, vert, loin * 2.0) : mix(vert, turquoise, loin * 2.0 - 1.0);',
		'	vec3 coul = eau * mix(l, 1.0, loin * 0.6);',	// le relief s'efface au loin
		'	gl_FragColor = vec4(coul, 1.0);',
		'}'
	].join('\n');
	var FONDS = {'2': FRAGMENT_MOSAIQUE, '3': FRAGMENT_SABLE};

	function shader(gl, type, source) {
		var s = gl.createShader(type);
		gl.shaderSource(s, source);
		gl.compileShader(s);
		return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
	}

	function programme(gl, vsrc, fsrc) {
		var vs = shader(gl, gl.VERTEX_SHADER, vsrc), fs = shader(gl, gl.FRAGMENT_SHADER, fsrc);
		if (!vs || !fs) {
			return null;
		}
		var p = gl.createProgram();
		gl.attachShader(p, vs);
		gl.attachShader(p, fs);
		gl.linkProgram(p);
		return gl.getProgramParameter(p, gl.LINK_STATUS) ? p : null;
	}

	// Houles en pixels calculés : vecteur d'onde, amplitude, pulsation (eau profonde : w ~ racine de k)
	function houles(resolution) {
		var v = [], courbure = 0, kref = 2 * Math.PI / (150 * TAILLE * resolution);
		for (var i = 0; i < N; i++) {
			var k = 2 * Math.PI / (HOULES[i][0] * TAILLE * resolution), ang = HOULES[i][1] * Math.PI / 180;
			var amp = HOULES[i][2] * 0.1 / k;	// cambrure a.k proportionnelle au 3e paramètre
			v.push(k * Math.cos(ang), k * Math.sin(ang), amp, VITESSE * Math.sqrt(k / kref));
			courbure += amp * k * k;
		}
		return {v: new Float32Array(v), prof: FOCALE / courbure};
	}

	function bandeau(el, mode) {
		var m = MODES[mode], piscine = !!FONDS[mode];	// piscine ou sable : le canvas peint le fond
		var canvas = document.createElement('canvas');
		canvas.className = 'lwsmer';
		canvas.setAttribute('aria-hidden', 'true');
		var gl = canvas.getContext('webgl', {alpha: true, premultipliedAlpha: true, antialias: false, depth: false});
		if (!gl) {
			return;
		}
		var prog = programme(gl, VERTEX, FRAGMENT), plat = programme(gl, VERTEX_PLAT, FRAGMENT_PLAT);
		var mosaique = piscine ? programme(gl, VERTEX_PLAT, FONDS[mode]) : null;
		if (!prog || !plat || (piscine && !mosaique)) {
			return;
		}
		var hl = houles(m.resolution);
		var maillage = gl.createBuffer(), nbsommets = 0;
		var quad = gl.createBuffer();
		gl.bindBuffer(gl.ARRAY_BUFFER, quad);
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
		var aProg = gl.getAttribLocation(prog, 'a'), aPlat = gl.getAttribLocation(plat, 'a');
		var aMos = piscine ? gl.getAttribLocation(mosaique, 'a') : -1;

		// Uniformes communs des programmes qui calculent la surface
		var surfaces = [prog].concat(piscine ? [mosaique] : []).map(function (p) {
			gl.useProgram(p);
			gl.uniform4fv(gl.getUniformLocation(p, 'houles'), hl.v);
			gl.uniform1f(gl.getUniformLocation(p, 'prof'), hl.prof);
			return {p: p, t: gl.getUniformLocation(p, 't'), taille: gl.getUniformLocation(p, 'taille')};
		});
		gl.useProgram(prog);
		gl.uniform1f(gl.getUniformLocation(prog, 'gain'), m.gain);
		gl.uniform1f(gl.getUniformLocation(prog, 'lointain'), m.lointain || 0);
		var uHauteur = gl.getUniformLocation(prog, 'hauteur');
		gl.useProgram(plat);
		gl.uniform1f(gl.getUniformLocation(plat, 'v'), m.gain * SEUIL);
		if (piscine) {
			gl.useProgram(mosaique);
			gl.uniform1f(gl.getUniformLocation(mosaique, 'res'), m.resolution);
		}
		gl.enable(gl.BLEND);
		gl.clearColor(0, 0, 0, 0);

		el.appendChild(canvas);

		// Maillage de la surface, débordant du bandeau : la lumière qui y arrive peut venir d'à côté
		function maille(w, h) {
			var marge = 24 * m.resolution, pts = [], pas = m.maille;
			for (var y = -marge; y < h + marge; y += pas) {
				for (var x = -marge; x < w + marge; x += pas) {
					var x2 = x + pas, y2 = y + pas;
					pts.push(x, y, x2, y, x, y2, x, y2, x2, y, x2, y2);
				}
			}
			gl.bindBuffer(gl.ARRAY_BUFFER, maillage);
			gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(pts), gl.STATIC_DRAW);
			nbsommets = pts.length / 2;
		}

		function aplat(attr) {
			gl.bindBuffer(gl.ARRAY_BUFFER, quad);
			gl.enableVertexAttribArray(attr);
			gl.vertexAttribPointer(attr, 2, gl.FLOAT, false, 0, 0);
			gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
		}

		var fixe = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var visible = true, dernier = 0, debut = performance.now(), largeur = 0, hauteur = 0;
		// Départ différent à chaque page : le motif ne « saute » pas toujours depuis la même figure
		var origine = (Date.now() / 1000) % 600;

		function dessine(maintenant) {
			var w = Math.max(1, Math.round(canvas.clientWidth * m.resolution));
			var h = Math.max(1, Math.round(canvas.clientHeight * m.resolution));
			if (w !== largeur || h !== hauteur) {
				largeur = canvas.width = w;
				hauteur = canvas.height = h;
				gl.viewport(0, 0, w, h);
				maille(w, h);
			}
			var t = origine + (maintenant - debut) / 1000;
			surfaces.forEach(function (s) {
				gl.useProgram(s.p);
				gl.uniform1f(s.t, t);
				gl.uniform2f(s.taille, w, h);
			});
			gl.useProgram(prog);
			gl.uniform1f(uHauteur, h);
			gl.clear(gl.COLOR_BUFFER_BIT);
			// 1. Lumière, additionnée triangle par triangle
			gl.useProgram(prog);
			gl.bindBuffer(gl.ARRAY_BUFFER, maillage);
			gl.enableVertexAttribArray(aProg);
			gl.vertexAttribPointer(aProg, 2, gl.FLOAT, false, 0, 0);
			gl.blendEquation(gl.FUNC_ADD);
			gl.blendFunc(gl.ONE, gl.ONE);
			gl.drawArrays(gl.TRIANGLES, 0, nbsommets);
			// 2. Niveau moyen retranché
			gl.useProgram(plat);
			gl.blendEquation(gl.FUNC_REVERSE_SUBTRACT);
			aplat(aPlat);
			// 3. Piscine ou sable : le fond, éclairé
			if (piscine) {
				gl.useProgram(mosaique);
				gl.blendEquation(gl.FUNC_ADD);
				if (m.lumiere) {
					// Lumière d'une couleur fixe (soleil légèrement chaud) ajoutée au fond, plutôt que teintée par lui
					gl.blendColor(m.lumiere[0], m.lumiere[1], m.lumiere[2], 0);
					gl.blendFunc(gl.ONE, gl.CONSTANT_COLOR);
				} else {
					gl.blendFunc(gl.ONE, gl.SRC_COLOR);
				}
				aplat(aMos);
			}
		}

		function boucle(maintenant) {
			if (!visible) {
				return;
			}
			if (maintenant - dernier >= 1000 / IMAGES_SEC) {
				dernier = maintenant;
				dessine(maintenant);
			}
			requestAnimationFrame(boucle);
		}

		dessine(performance.now());
		if (fixe) {
			window.addEventListener('resize', function () { dessine(performance.now()); });
			return;
		}
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entrees) {
				var avant = visible;
				visible = entrees[0].isIntersecting;
				if (visible && !avant) {
					requestAnimationFrame(boucle);
				}
			}).observe(el);
		}
		requestAnimationFrame(boucle);
	}

	function demarre() {
		var candidats = document.querySelectorAll('table.table-fiche-title, div.object-banner-tab-container, div.opened-dash-board-wrap');
		for (var i = 0; i < candidats.length; i++) {
			var mode = getComputedStyle(candidats[i]).getPropertyValue('--lwsmer').trim();
			if (MODES[mode]) {
				bandeau(candidats[i], mode);
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', demarre);
	} else {
		demarre();
	}
})();
