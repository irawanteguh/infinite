(() => {
    'use strict';
    const host = document.querySelector('[data-scene]');
    if (!host) return;
    const canvas = host.querySelector('canvas');
    const control = host.querySelector('.scene-motion');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const login = host.dataset.scene === 'core';
    const interaction = login ? host.closest('.login-story') || host : host;
    const lowPower = navigator.connection?.saveData || navigator.hardwareConcurrency <= 4 || navigator.deviceMemory <= 4;
    const tau = 2 * Math.PI;

    // The tangent and its perpendiculars form a continuous frame, including at the crossing.
    function sculpture(segments, sides) {
        const vertices = [], indices = [];
        const {sin, cos, hypot} = Math;
        for (let i = 0; i <= segments; i++) {
            const t = i * tau / segments;
            const x = 1.25 * sin(t), y = .575 * sin(2 * t), z = .39 * cos(t);
            const dx = 1.25 * cos(t), dy = 1.15 * cos(2 * t), dz = -.39 * sin(t);
            const xy = hypot(dx, dy), len = hypot(xy, dz);
            const side = [-dy / xy, dx / xy, 0];
            const up = [-dz * dx / (xy * len), -dz * dy / (xy * len), xy / len];
            const twist = 2 * t + .6;
            const a = side.map((v, k) => v * cos(twist) + up[k] * sin(twist));
            const b = up.map((v, k) => v * cos(twist) - side[k] * sin(twist));
            const width = .249 + .024 * sin(t * 2), depth = .158;
            for (let j = 0; j <= sides; j++) {
                const u = j * tau / sides;
                const position = [x, y, z].map((v, k) => v + width * cos(u) * a[k] + depth * sin(u) * b[k]);
                const normal = a.map((v, k) => cos(u) * v / width + sin(u) * b[k] / depth);
                vertices.push(...position, ...normal, t, u);
                if (i === segments || j === sides) continue;
                const p = i * (sides + 1) + j, q = p + sides + 1;
                indices.push(p, p + 1, q, q, p + 1, q + 1);
            }
        }
        return {vertices: new Float32Array(vertices), indices: new Uint16Array(indices)};
    }

    // The camera orbits the mesh. Particles follow offset paths or converge on the centreline.
    const vertex = `
        attribute vec3 position, normal;
        attribute vec2 uv;
        uniform vec3 angles;
        uniform mediump float aspect, time, pulse, converge, particles, resolution, ambient;
        varying mediump vec3 N, P;
        varying mediump vec2 path;
        mat2 rotate(float angle) {
            float c=cos(angle), s=sin(angle);
            return mat2(c,s,-s,c);
        }
        vec3 orient(vec3 p) {
            p.yz=rotate(angles.x)*p.yz;
            p.xz=rotate(angles.y)*p.xz;
            p.xy=rotate(angles.z)*p.xy;
            return p;
        }
        void main() {
            vec3 p=position;
            path=uv;
            if (particles>.5) {
                float t=uv.x+time*(.13+.06*uv.y+converge*.45);
                vec3 core=vec3(1.25*sin(t),.575*sin(2.*t),.39*cos(t));
                float r=(.26+.34*uv.y)*(1.-.7*converge);
                p=core+position*r;
                if (ambient>.5) {
                    vec3 drift=position*vec3(2.1,1.3,1.1);
                    drift.x+=.10*sin(time*.19+uv.x);
                    drift.y+=.12*cos(time*.16+uv.x);
                    p=mix(drift,p,converge);
                }
                gl_PointSize=(1.5+3.5*uv.y)*resolution;
            } else {
                p+=normalize(normal)*pulse*.012;
            }
            P=orient(p);
            P.y+=.035*sin(.64*time);
            N=orient(normal);
            float w=1.-P.z/6.;
            float scale=min(.58,1.17/aspect);
            gl_Position=vec4(P.x*scale,P.y*scale*aspect,-P.z*.2,w);
        }`;
    const fragment = `
        precision mediump float;
        varying mediump vec3 N, P;
        varying mediump vec2 path;
        uniform vec3 teal, deep, mint, gold, warning;
        uniform float particles, time, pulse, alert, offline, success, ambient;
        void main() {
            vec3 white=vec3(1.);
            if (particles>.5) {
                float radius=length(gl_PointCoord-.5);
                float fade=1.-smoothstep(.17,.5,radius);
                vec3 color=mix(mix(teal,mint,ambient*.2),gold,step(.65,path.y));
                gl_FragColor=vec4(color,fade*(.3+.6*path.y)*(1.-offline));
                return;
            }
            vec3 n=normalize(N);
            vec3 eye=normalize(vec3(0.,0.,6.)-P);
            vec3 r=reflect(-eye,n);
            float rim=pow(1.-abs(dot(n,eye)),2.);
            float light=.5+.5*dot(n,normalize(vec3(-.4,.85,.55)));
            float wave=.5+.5*sin(path.y*3.+path.x*2.+.2*sin(time*.5));
            float facet=.5+.5*sin(path.y*12.+path.x*4.);
            float stripe=.5+.5*cos(path.y*2.-path.x*2.);
            float metal=smoothstep(.985,.995,stripe);
            float flow=pow(.5+.5*cos(path.x*4.-time*1.2),10.);
            // Studio reflections on the outer glass and a fine, inlaid metal seam.
            float panel=abs(r.y+.24*r.x+.15);
            float reflection=1.-smoothstep(.025,.26,panel);
            float edge=1.-smoothstep(.005,.065,abs(r.x+.36*r.z-.42));
            float spots=pow(max(dot(r,normalize(vec3(-.6,.65,.3))),0.),18.);
            vec3 color=mix(deep,teal,smoothstep(.05,.54,light*.64+wave*.38));
            color=mix(color,mint,clamp(pow(light,3.)*.62+wave*.29,0.,1.));
            color=mix(color,deep,.34*(1.-wave)+.14*(1.-facet));
            color=mix(color,mint,rim*.78+flow*.08+pulse*.06);
            color=mix(color,mix(deep,gold,.48+light*.52),metal);
            color=mix(color,white,clamp(.53*reflection+.64*edge+.8*spots+.23*rim+.38*pow(facet,16.),0.,.94));
            color=mix(color,warning,alert*.44);
            color=mix(color,mint,success*.45);
            color=mix(color,vec3(dot(color,vec3(.3,.59,.11))),offline*.75);
            gl_FragColor=vec4(color,1.);
        }`;

    function createRenderer(gl) {
        const buffers = [], shaders = [];
        const program = gl.createProgram();
        function dispose() {
            buffers.forEach(buffer => gl.deleteBuffer(buffer));
            shaders.forEach(shader => gl.deleteShader(shader));
            gl.deleteProgram(program);
        }
        function compile(type, source) {
            const shader = gl.createShader(type);
            shaders.push(shader);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) throw Error('Shader compilation failed');
            gl.attachShader(program, shader);
        }
        function upload(data, target = gl.ARRAY_BUFFER) {
            const buffer = gl.createBuffer();
            buffers.push(buffer);
            gl.bindBuffer(target, buffer);
            gl.bufferData(target, data, gl.STATIC_DRAW);
            return buffer;
        }
        const locations = {};
        function scalar(key, value) { gl.uniform1f(locations[key], value); }
        function bind(buffer) {
            gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
            ['position', 'normal', 'uv'].forEach((key, i) => {
                gl.vertexAttribPointer(locations[key], i === 2 ? 2 : 3, gl.FLOAT, false, 32, i * 12);
            });
        }
        try {
            compile(gl.VERTEX_SHADER, vertex);
            compile(gl.FRAGMENT_SHADER, fragment);
            gl.linkProgram(program);
            if (!gl.getProgramParameter(program, gl.LINK_STATUS)) throw Error('Shader link failed');
            gl.useProgram(program);
            ['position', 'normal', 'uv'].forEach(key => {
                locations[key] = gl.getAttribLocation(program, key);
                gl.enableVertexAttribArray(locations[key]);
            });
            ['angles', 'aspect', 'time', 'pulse', 'converge', 'particles', 'resolution', 'alert', 'offline', 'success', 'ambient']
                .forEach(key => { locations[key] = gl.getUniformLocation(program, key); });
            const styles = getComputedStyle(host);
            const palette = {teal: 'sp-teal', deep: 'sp-deep', mint: 'sp-mint', gold: 'sp-gold', warning: 'app-status-red-text'};
            Object.entries(palette).forEach(([key, token]) => {
                const hex = styles.getPropertyValue('--' + token).trim();
                const rgb = hex.slice(1).match(/../g).map(v => parseInt(v, 16) / 255);
                gl.uniform3fv(gl.getUniformLocation(program, key), rgb);
            });
            scalar('ambient', Number(login));
            const mesh = lowPower ? sculpture(144, 22) : sculpture(256, 40);
            const surface = upload(mesh.vertices);
            upload(mesh.indices, gl.ELEMENT_ARRAY_BUFFER);
            const count = lowPower ? 90 : 240;
            const points = [];
            for (let i = 0; i < count; i++) {
                if (login) {
                    // Sample once per mount; drift stays on the existing GPU render loop.
                    points.push(Math.random() * 2 - 1, Math.random() * 2 - 1, Math.random() * 2 - 1,
                        0, 0, 1, Math.random() * tau, Math.random());
                } else {
                    const phi = i * 2.4;
                    points.push(Math.cos(phi), Math.sin(phi), Math.sin(5 * phi), 0, 0, 1, tau * i / count, (i * .618) % 1);
                }
            }
            const dust = upload(new Float32Array(points));
            gl.enable(gl.DEPTH_TEST);
            gl.enable(gl.BLEND);
            gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA, gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
            return {
                dispose,
                draw(time, x, y, scroll, state, intensity, ratio) {
                    gl.viewport(0, 0, canvas.width, canvas.height);
                    gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
                    scalar('aspect', canvas.width / canvas.height);
                    scalar('resolution', ratio);
                    scalar('time', time);
                    scalar('pulse', state === 'focus' ? .5 + .5 * Math.sin(time * 3) : 0);
                    scalar('converge', intensity);
                    scalar('alert', state === 'error' ? .75 + .25 * Math.sin(time * 4) : 0);
                    scalar('offline', Number(state === 'offline'));
                    scalar('success', Number(state === 'success'));
                    gl.uniform3f(locations.angles, -.14 + .18 * y + .07 * Math.cos(time * .45),
                        .21 + x * .28 + .14 * Math.sin(time * .34) + scroll * .38, .22 + scroll * .15);
                    scalar('particles', 0);
                    bind(surface);
                    gl.drawElements(gl.TRIANGLES, mesh.indices.length, gl.UNSIGNED_SHORT, 0);
                    scalar('particles', 1);
                    bind(dust);
                    gl.drawArrays(gl.POINTS, 0, count);
                }
            };
        } catch (error) {
            dispose();
            throw error;
        }
    }

    let paused = false;
    function mount() {
        let gl, renderer, frame = 0, visible = false, failed = false;
        let last = 0, time = 0, frames = 0, sample = 0, intensity = 0;
        let x = 0, y = 0, goalX = 0, goalY = 0;
        let limit = lowPower ? 30 : 60, quality = lowPower ? 1 : 1.6;
        let ratio = 1;
        const events = new AbortController();
        const options = {signal: events.signal};
        const still = () => reduced.matches || paused;
        function stop() {
            cancelAnimationFrame(frame);
            frame = last = sample = frames = 0;
        }
        function reset() {
            stop();
            renderer?.dispose();
            renderer = null;
            host.classList.remove('scene-ready');
            if (control) control.hidden = true;
        }
        function fit() {
            const w = host.clientWidth, h = host.clientHeight;
            if (!w || !h) return;
            ratio = Math.min(window.devicePixelRatio || 1, quality, Math.sqrt(1100000 / (w * h)));
            canvas.width = Math.round(w * ratio);
            canvas.height = Math.round(h * ratio);
        }
        function render(now) {
            frame = 0;
            try {
                if (!renderer) {
                    gl = canvas.getContext('webgl', {alpha: true, antialias: !lowPower, powerPreference: 'low-power'});
                    if (!gl) { failed = true; return; }
                    renderer = createRenderer(gl);
                    fit();
                }
                if (!still()) frame = requestAnimationFrame(render);
                const elapsed = last ? now - last : 0;
                if (last && elapsed < 1000 / limit - 1 && !still()) return;
                last = now;
                if (!still()) {
                    // Sample delivered frames, not the monitor refresh rate.
                    if (!sample) sample = now;
                    if (++frames === 36) {
                        const fps = 35000 / (now - sample);
                        if (fps < limit * .72 && quality > .75) {
                            quality = Math.max(.75, quality * .74);
                            limit = limit === 60 ? 30 : 24;
                            fit();
                        }
                        frames = sample = 0;
                    }
                    time = (time + Math.min(elapsed, 64) * .001) % (tau * 100);
                    x += (goalX - x) * .07;
                    y += (goalY - y) * .07;
                }
                const state = host.dataset.state || 'idle';
                const target = Number(state === 'authenticating' || state === 'success');
                intensity += (target - intensity) * (still() ? 1 : .09);
                const scroll = host.dataset.scene === 'ecosystem' && !still()
                    ? Math.min(1, window.scrollY / Math.max(1, host.clientHeight)) : 0;
                renderer.draw(time, x, y, scroll, state, intensity, ratio);
                host.classList.add('scene-ready');
                if (control) control.hidden = reduced.matches;
            } catch (error) {
                failed = true;
                reset();
            }
        }
        function update() {
            stop();
            if (!failed && visible && !document.hidden && !gl?.isContextLost()) frame = requestAnimationFrame(render);
        }
        const intersection = new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting && host.clientWidth > 0;
            update();
        });
        const resize = new ResizeObserver(() => {
            if (renderer && host.clientWidth) fit();
            update();
        });
        const stateObserver = new MutationObserver(() => { if (still()) update(); });
        intersection.observe(host);
        resize.observe(host);
        stateObserver.observe(host, {attributes: true, attributeFilter: ['data-state']});
        interaction.addEventListener('pointermove', event => {
            if (event.pointerType === 'touch' || still()) return;
            const rect = interaction.getBoundingClientRect();
            goalX = (event.clientX - rect.left) * 2 / rect.width - 1;
            goalY = (event.clientY - rect.top) * 2 / rect.height - 1;
        }, options);
        interaction.addEventListener('pointerleave', () => { goalX = goalY = 0; }, options);
        control?.addEventListener('click', () => {
            paused = !paused;
            control.setAttribute('aria-label', paused ? 'Lanjutkan animasi 3D' : 'Jeda animasi 3D');
            control.firstElementChild.className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
            update();
        }, options);
        reduced.addEventListener('change', update, options);
        document.addEventListener('visibilitychange', update, options);
        canvas.addEventListener('webglcontextlost', event => {
            event.preventDefault();
            reset();
        }, options);
        canvas.addEventListener('webglcontextrestored', () => { failed = false; update(); }, options);
        window.addEventListener('pagehide', () => {
            events.abort();
            intersection.disconnect();
            resize.disconnect();
            stateObserver.disconnect();
            reset();
        }, {once: true});
    }
    if (!window.IntersectionObserver || !window.ResizeObserver || !window.AbortController) return;
    mount();
    window.addEventListener('pageshow', event => { if (event.persisted) mount(); });
})();
