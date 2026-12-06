/* Copyright (C) 2026 Watt & Sea
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/*
 * Reflets du bandeau de titre (LOOKWATTANDSEA_BANDEAU_TITRE = mer) : la lumière de la surface qui danse sur le
 * sable, calculée dans un <canvas> WebGL, sans image. Bruit de Worley animé (arêtes F2 - F1 entre cellules dont
 * les centres oscillent), coordonnées ondulées, deux couches d'échelles différentes.
 *
 * Doux et discret : rendu à demi-résolution (flou naturel), mouvement très lent, blanc à faible opacité fondu
 * dans le bleu (mix-blend-mode dans le CSS). Une image fixe si le système demande moins d'animations ; arrêt quand
 * le bandeau sort de l'écran ou que l'onglet est caché. Sans WebGL : le bandeau reste un dégradé uni.
 *
 * Les bandeaux sont choisis par le CSS du module, qui leur donne la variable --lwsmer: 1.
 */
(function () {
	'use strict';

	var RESOLUTION = 0.5;	// pixels calculés par pixel CSS
	var VITESSE = 0.10;		// temps du motif par seconde : très lent
	var IMAGES_SEC = 30;

	var VERTEX = 'attribute vec2 a; void main() { gl_Position = vec4(a, 0.0, 1.0); }';
	var FRAGMENT = [
		'precision mediump float;',
		'uniform vec2 taille;',		// en pixels calculés
		'uniform float t;',
		'uniform float echelle;',	// pixels calculés par cellule
		'vec2 hasard(vec2 c) {',
		'	return fract(sin(vec2(dot(c, vec2(127.1, 311.7)), dot(c, vec2(269.5, 183.3)))) * 43758.5453);',
		'}',
		// Arêtes lumineuses entre cellules : 1 sur l'arête, 0 au centre
		'float reflets(vec2 p, float t) {',
		'	p += 0.30 * vec2(sin(p.y * 1.6 + t * 0.9), sin(p.x * 1.3 - t * 0.7));',
		'	vec2 c = floor(p), f = fract(p);',
		'	float f1 = 8.0, f2 = 8.0;',
		'	for (int j = -1; j <= 1; j++) {',
		'		for (int i = -1; i <= 1; i++) {',
		'			vec2 o = vec2(float(i), float(j));',
		'			vec2 h = hasard(c + o);',
		'			vec2 centre = o + 0.5 + 0.38 * sin(t + 6.2831 * h);',
		'			float d = length(centre - f);',
		'			if (d < f1) { f2 = f1; f1 = d; } else if (d < f2) { f2 = d; }',
		'		}',
		'	}',
		'	float a = 1.0 - smoothstep(0.0, 0.22, f2 - f1);',
		'	return a * a * a;',
		'}',
		'void main() {',
		'	vec2 p = gl_FragCoord.xy / echelle;',
		'	float l = 0.62 * reflets(p, t) + 0.38 * reflets(p * 1.45 + vec2(3.7, 1.9), t * 1.3 + 2.0);',
		// La lumière faiblit un peu vers le bas du bandeau (le fond s'éloigne de la surface)
		'	l *= 0.75 + 0.25 * gl_FragCoord.y / taille.y;',
		'	gl_FragColor = vec4(vec3(l), l);',
		'}'
	].join('\n');

	function shader(gl, type, source) {
		var s = gl.createShader(type);
		gl.shaderSource(s, source);
		gl.compileShader(s);
		return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
	}

	function bandeau(el) {
		var canvas = document.createElement('canvas');
		canvas.className = 'lwsmer';
		canvas.setAttribute('aria-hidden', 'true');
		var gl = canvas.getContext('webgl', {alpha: true, premultipliedAlpha: true, antialias: false, depth: false});
		if (!gl) {
			return;
		}
		var vs = shader(gl, gl.VERTEX_SHADER, VERTEX), fs = shader(gl, gl.FRAGMENT_SHADER, FRAGMENT);
		if (!vs || !fs) {
			return;
		}
		var prog = gl.createProgram();
		gl.attachShader(prog, vs);
		gl.attachShader(prog, fs);
		gl.linkProgram(prog);
		if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) {
			return;
		}
		gl.useProgram(prog);
		var buf = gl.createBuffer();
		gl.bindBuffer(gl.ARRAY_BUFFER, buf);
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
		var a = gl.getAttribLocation(prog, 'a');
		gl.enableVertexAttribArray(a);
		gl.vertexAttribPointer(a, 2, gl.FLOAT, false, 0, 0);
		var uTaille = gl.getUniformLocation(prog, 'taille');
		var uT = gl.getUniformLocation(prog, 't');
		var uEchelle = gl.getUniformLocation(prog, 'echelle');

		el.appendChild(canvas);

		var fixe = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var visible = true, dernier = 0, debut = performance.now(), largeur = 0, hauteur = 0;
		// Départ différent à chaque page : le motif ne « saute » pas toujours depuis la même figure
		var origine = (Date.now() / 1000) % 1000;

		function dessine(maintenant) {
			var w = Math.max(1, Math.round(canvas.clientWidth * RESOLUTION));
			var h = Math.max(1, Math.round(canvas.clientHeight * RESOLUTION));
			if (w !== largeur || h !== hauteur) {
				largeur = canvas.width = w;
				hauteur = canvas.height = h;
				gl.viewport(0, 0, w, h);
			}
			gl.uniform2f(uTaille, w, h);
			gl.uniform1f(uT, origine + (maintenant - debut) / 1000 * VITESSE);
			gl.uniform1f(uEchelle, 95 * RESOLUTION);	// une cellule ≈ 95 px à l'écran
			gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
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
		var candidats = document.querySelectorAll('table.table-fiche-title, div.object-banner-tab-container');
		for (var i = 0; i < candidats.length; i++) {
			if (getComputedStyle(candidats[i]).getPropertyValue('--lwsmer').trim() === '1') {
				bandeau(candidats[i]);
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', demarre);
	} else {
		demarre();
	}
})();
