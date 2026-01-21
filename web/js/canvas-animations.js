/**
 * Canvas Animations JavaScript
 * Multi-animation Three.js system with per-page configuration
 *
 * Supported animations:
 * - cubes (default): Rotating transparent cubes
 * - particles: Floating particle field
 * - waves: Animated wave mesh
 * - stars: Starfield with depth movement
 * - geometric: Rotating wireframe polyhedra
 * - network: Connected nodes network
 */

(function() {
    'use strict';

    class CanvasAnimations {
        constructor() {
            this.canvas = null;
            this.config = {};
            this.currentPage = null;
            this.scene = null;
            this.animationType = 'cubes';
            this.animationFrameId = null;
            this.init();
        }

        init() {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.setup());
            } else {
                this.setup();
            }
        }

        setup() {
            this.canvas = document.querySelector('[data-canvas-page]');
            if (!this.canvas) return;

            try {
                this.config = JSON.parse(this.canvas.dataset.config || '{}');
            } catch (e) {
                console.error('Failed to parse canvas config:', e);
                this.config = {};
            }

            this.currentPage = this.canvas.dataset.canvasPage || 'unknown';
            this.animationType = this.config.threeJS?.animation || 'cubes';

            console.log('Canvas initialized for page:', this.currentPage);
            console.log('Animation type:', this.animationType);
            console.log('Configuration:', this.config);

            this.handleResize();
            window.addEventListener('resize', () => this.handleResize());
            window.addEventListener('themechange', (e) => {
                if (e.detail && e.detail.theme) {
                    this.handleThemeChange(e.detail.theme);
                }
            });

            this.initAnimation();
        }

        /**
         * Animation Router - initializes the correct animation based on config
         */
        initAnimation() {
            if (typeof THREE === 'undefined') {
                console.error('Three.js library not loaded');
                return;
            }

            const animationMap = {
                'cubes': () => this.initCubesAnimation(),
                'particles': () => this.initParticlesAnimation(),
                'waves': () => this.initWavesAnimation(),
                'stars': () => this.initStarsAnimation(),
                'geometric': () => this.initGeometricAnimation(),
                'network': () => this.initNetworkAnimation()
            };

            const initFn = animationMap[this.animationType];
            if (initFn) {
                initFn();
                console.log('Animation started:', this.animationType);
            } else {
                console.warn('Unknown animation type:', this.animationType, '- falling back to cubes');
                this.initCubesAnimation();
            }
        }

        /**
         * Get current theme
         */
        getCurrentTheme() {
            return document.documentElement.getAttribute('data-bs-theme') || 'light';
        }

        /**
         * Get theme-aware colors
         */
        getThemeColors() {
            const isDark = this.getCurrentTheme() === 'dark';
            return {
                background: isDark ? 0x0a0a0a : 0xf5f5f5,
                primary: isDark ? 0x4f46e5 : 0x2563eb,
                secondary: isDark ? 0x7c3aed : 0x9333ea,
                accent: isDark ? 0x06b6d4 : 0x0891b2,
                text: isDark ? 0xffffff : 0x1f2937,
                muted: isDark ? 0x374151 : 0x9ca3af
            };
        }

        /**
         * Create base scene with camera and renderer
         */
        createBaseScene(options = {}) {
            const colors = this.getThemeColors();
            const config = this.config.threeJS || {};

            const scene = new THREE.Scene();
            scene.background = new THREE.Color(options.transparent ? null : colors.background);
            if (options.transparent) {
                scene.background = null;
            }

            const fov = config.camera?.fov || options.fov || 75;
            const camera = new THREE.PerspectiveCamera(
                fov,
                window.innerWidth / window.innerHeight,
                0.1,
                1000
            );
            camera.position.z = config.camera?.position?.z || options.cameraZ || 5;

            const renderer = new THREE.WebGLRenderer({
                canvas: this.canvas,
                antialias: true,
                alpha: options.transparent || false
            });
            renderer.setSize(window.innerWidth, window.innerHeight);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

            return { scene, camera, renderer, colors };
        }

        // ========================================
        // CUBES ANIMATION (Default)
        // ========================================
        initCubesAnimation() {
            const { scene, camera, renderer, colors } = this.createBaseScene();
            const config = this.config.threeJS || {};

            const cubeCount = config.cubeCount || 3;
            const cubeSize = config.cubeSize || 1;
            const opacity = config.opacity || 0.4;
            const speed = config.speed || 0.003;

            const geometry = new THREE.BoxGeometry(cubeSize, cubeSize, cubeSize);
            const cubes = [];
            const cubeColors = [colors.primary, colors.secondary, colors.accent];

            for (let i = 0; i < cubeCount; i++) {
                const material = new THREE.MeshPhongMaterial({
                    color: cubeColors[i % cubeColors.length],
                    opacity: opacity,
                    transparent: true
                });
                const cube = new THREE.Mesh(geometry, material);
                cube.position.x = (i - (cubeCount - 1) / 2) * 2.5;
                cube.userData.rotationSpeed = speed + (i * 0.002);
                cubes.push(cube);
                scene.add(cube);
            }

            const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
            const directionalLight = new THREE.DirectionalLight(0xffffff, 0.4);
            directionalLight.position.set(5, 5, 5);
            scene.add(ambientLight);
            scene.add(directionalLight);

            this.scene = {
                type: 'cubes',
                scene, camera, renderer,
                objects: cubes,
                lights: [ambientLight, directionalLight]
            };

            this.animateCubes();
        }

        animateCubes() {
            if (!this.scene || this.scene.type !== 'cubes') return;

            this.scene.objects.forEach(cube => {
                cube.rotation.x += cube.userData.rotationSpeed;
                cube.rotation.y += cube.userData.rotationSpeed * 0.7;
            });

            this.scene.renderer.render(this.scene.scene, this.scene.camera);
            this.animationFrameId = requestAnimationFrame(() => this.animateCubes());
        }

        // ========================================
        // PARTICLES ANIMATION
        // ========================================
        initParticlesAnimation() {
            const { scene, camera, renderer, colors } = this.createBaseScene({ cameraZ: 3 });
            const config = this.config.threeJS || {};

            const particleCount = config.particleCount || 800;
            const particleSize = config.particleSize || 0.015;
            const spread = config.spread || 15;
            const speed = config.speed || 0.0003;

            const geometry = new THREE.BufferGeometry();
            const positions = new Float32Array(particleCount * 3);
            const velocities = new Float32Array(particleCount * 3);

            for (let i = 0; i < particleCount * 3; i += 3) {
                positions[i] = (Math.random() - 0.5) * spread;
                positions[i + 1] = (Math.random() - 0.5) * spread;
                positions[i + 2] = (Math.random() - 0.5) * spread;

                velocities[i] = (Math.random() - 0.5) * speed;
                velocities[i + 1] = (Math.random() - 0.5) * speed;
                velocities[i + 2] = (Math.random() - 0.5) * speed;
            }

            geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));

            const material = new THREE.PointsMaterial({
                size: particleSize,
                color: colors.primary,
                transparent: true,
                opacity: 0.6,
                sizeAttenuation: true
            });

            const particles = new THREE.Points(geometry, material);
            scene.add(particles);

            this.scene = {
                type: 'particles',
                scene, camera, renderer,
                objects: [particles],
                velocities: velocities,
                spread: spread
            };

            this.animateParticles();
        }

        animateParticles() {
            if (!this.scene || this.scene.type !== 'particles') return;

            const particles = this.scene.objects[0];
            const positions = particles.geometry.attributes.position.array;
            const velocities = this.scene.velocities;
            const spread = this.scene.spread;

            for (let i = 0; i < positions.length; i += 3) {
                positions[i] += velocities[i];
                positions[i + 1] += velocities[i + 1];
                positions[i + 2] += velocities[i + 2];

                // Wrap around edges
                for (let j = 0; j < 3; j++) {
                    if (positions[i + j] > spread / 2) positions[i + j] = -spread / 2;
                    if (positions[i + j] < -spread / 2) positions[i + j] = spread / 2;
                }
            }

            particles.geometry.attributes.position.needsUpdate = true;
            particles.rotation.y += 0.0001;

            this.scene.renderer.render(this.scene.scene, this.scene.camera);
            this.animationFrameId = requestAnimationFrame(() => this.animateParticles());
        }

        // ========================================
        // WAVES ANIMATION
        // ========================================
        initWavesAnimation() {
            const { scene, camera, renderer, colors } = this.createBaseScene({ cameraZ: 4, fov: 60 });
            const config = this.config.threeJS || {};

            const segments = config.segments || 50;
            const waveHeight = config.waveHeight || 0.3;
            const waveSpeed = config.waveSpeed || 0.02;

            camera.position.set(0, 2, 4);
            camera.lookAt(0, 0, 0);

            const geometry = new THREE.PlaneGeometry(10, 10, segments, segments);
            const material = new THREE.MeshPhongMaterial({
                color: colors.primary,
                wireframe: true,
                transparent: true,
                opacity: 0.3,
                side: THREE.DoubleSide
            });

            const plane = new THREE.Mesh(geometry, material);
            plane.rotation.x = -Math.PI / 2.5;
            plane.position.y = -1;
            scene.add(plane);

            const ambientLight = new THREE.AmbientLight(0xffffff, 0.5);
            scene.add(ambientLight);

            this.scene = {
                type: 'waves',
                scene, camera, renderer,
                objects: [plane],
                originalPositions: geometry.attributes.position.array.slice(),
                waveHeight: waveHeight,
                waveSpeed: waveSpeed,
                time: 0
            };

            this.animateWaves();
        }

        animateWaves() {
            if (!this.scene || this.scene.type !== 'waves') return;

            const plane = this.scene.objects[0];
            const positions = plane.geometry.attributes.position.array;
            const original = this.scene.originalPositions;
            this.scene.time += this.scene.waveSpeed;

            for (let i = 0; i < positions.length; i += 3) {
                const x = original[i];
                const y = original[i + 1];
                positions[i + 2] = original[i + 2] +
                    Math.sin(x * 0.5 + this.scene.time) * this.scene.waveHeight +
                    Math.sin(y * 0.3 + this.scene.time * 0.8) * this.scene.waveHeight * 0.5;
            }

            plane.geometry.attributes.position.needsUpdate = true;

            this.scene.renderer.render(this.scene.scene, this.scene.camera);
            this.animationFrameId = requestAnimationFrame(() => this.animateWaves());
        }

        // ========================================
        // STARS ANIMATION
        // ========================================
        initStarsAnimation() {
            const { scene, camera, renderer } = this.createBaseScene({ transparent: true, cameraZ: 1 });
            const config = this.config.threeJS || {};

            const starCount = config.starCount || 1000;
            const depth = config.depth || 50;
            const speed = config.speed || 0.05;

            renderer.setClearColor(0x000000, 0);

            const geometry = new THREE.BufferGeometry();
            const positions = new Float32Array(starCount * 3);
            const sizes = new Float32Array(starCount);

            for (let i = 0; i < starCount; i++) {
                positions[i * 3] = (Math.random() - 0.5) * 20;
                positions[i * 3 + 1] = (Math.random() - 0.5) * 20;
                positions[i * 3 + 2] = Math.random() * depth - depth;
                sizes[i] = Math.random() * 2 + 0.5;
            }

            geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            geometry.setAttribute('size', new THREE.BufferAttribute(sizes, 1));

            const colors = this.getThemeColors();
            const material = new THREE.PointsMaterial({
                size: 0.02,
                color: colors.muted,
                transparent: true,
                opacity: 0.7,
                sizeAttenuation: true
            });

            const stars = new THREE.Points(geometry, material);
            scene.add(stars);

            this.scene = {
                type: 'stars',
                scene, camera, renderer,
                objects: [stars],
                depth: depth,
                speed: speed
            };

            this.animateStars();
        }

        animateStars() {
            if (!this.scene || this.scene.type !== 'stars') return;

            const stars = this.scene.objects[0];
            const positions = stars.geometry.attributes.position.array;

            for (let i = 0; i < positions.length; i += 3) {
                positions[i + 2] += this.scene.speed;

                if (positions[i + 2] > 1) {
                    positions[i + 2] = -this.scene.depth;
                    positions[i] = (Math.random() - 0.5) * 20;
                    positions[i + 1] = (Math.random() - 0.5) * 20;
                }
            }

            stars.geometry.attributes.position.needsUpdate = true;

            this.scene.renderer.render(this.scene.scene, this.scene.camera);
            this.animationFrameId = requestAnimationFrame(() => this.animateStars());
        }

        // ========================================
        // GEOMETRIC ANIMATION
        // ========================================
        initGeometricAnimation() {
            const { scene, camera, renderer, colors } = this.createBaseScene({ cameraZ: 6 });
            const config = this.config.threeJS || {};

            const shapeCount = config.shapeCount || 5;
            const speed = config.speed || 0.002;
            const opacity = config.opacity || 0.25;

            const geometries = [
                new THREE.IcosahedronGeometry(1, 0),
                new THREE.OctahedronGeometry(1, 0),
                new THREE.TetrahedronGeometry(1, 0),
                new THREE.DodecahedronGeometry(0.8, 0),
                new THREE.TorusGeometry(0.7, 0.3, 8, 16)
            ];

            const shapes = [];
            const shapeColors = [colors.primary, colors.secondary, colors.accent, colors.muted, colors.primary];

            for (let i = 0; i < shapeCount; i++) {
                const material = new THREE.MeshBasicMaterial({
                    color: shapeColors[i % shapeColors.length],
                    wireframe: true,
                    transparent: true,
                    opacity: opacity
                });

                const shape = new THREE.Mesh(geometries[i % geometries.length], material);

                // Position in a circle
                const angle = (i / shapeCount) * Math.PI * 2;
                const radius = 2.5;
                shape.position.x = Math.cos(angle) * radius;
                shape.position.y = Math.sin(angle) * radius * 0.5;
                shape.position.z = Math.sin(angle) * radius * 0.3;

                shape.userData.rotationSpeed = speed * (0.5 + Math.random());
                shape.userData.orbitSpeed = speed * 0.3 * (i % 2 === 0 ? 1 : -1);
                shape.userData.angle = angle;

                shapes.push(shape);
                scene.add(shape);
            }

            this.scene = {
                type: 'geometric',
                scene, camera, renderer,
                objects: shapes,
                time: 0
            };

            this.animateGeometric();
        }

        animateGeometric() {
            if (!this.scene || this.scene.type !== 'geometric') return;

            this.scene.time += 0.01;

            this.scene.objects.forEach((shape, i) => {
                shape.rotation.x += shape.userData.rotationSpeed;
                shape.rotation.y += shape.userData.rotationSpeed * 0.7;

                // Gentle orbit
                shape.userData.angle += shape.userData.orbitSpeed;
                const radius = 2.5;
                shape.position.x = Math.cos(shape.userData.angle) * radius;
                shape.position.y = Math.sin(shape.userData.angle) * radius * 0.5 + Math.sin(this.scene.time + i) * 0.2;
            });

            this.scene.renderer.render(this.scene.scene, this.scene.camera);
            this.animationFrameId = requestAnimationFrame(() => this.animateGeometric());
        }

        // ========================================
        // NETWORK ANIMATION
        // ========================================
        initNetworkAnimation() {
            const { scene, camera, renderer, colors } = this.createBaseScene({ cameraZ: 8 });
            const config = this.config.threeJS || {};

            const nodeCount = config.nodeCount || 30;
            const connectionDistance = config.connectionDistance || 3;
            const speed = config.speed || 0.002;
            const spread = config.spread || 8;

            // Create nodes
            const nodeGeometry = new THREE.SphereGeometry(0.08, 8, 8);
            const nodeMaterial = new THREE.MeshBasicMaterial({
                color: colors.primary,
                transparent: true,
                opacity: 0.6
            });

            const nodes = [];
            for (let i = 0; i < nodeCount; i++) {
                const node = new THREE.Mesh(nodeGeometry, nodeMaterial.clone());
                node.position.set(
                    (Math.random() - 0.5) * spread,
                    (Math.random() - 0.5) * spread,
                    (Math.random() - 0.5) * spread * 0.5
                );
                node.userData.velocity = new THREE.Vector3(
                    (Math.random() - 0.5) * speed,
                    (Math.random() - 0.5) * speed,
                    (Math.random() - 0.5) * speed * 0.5
                );
                nodes.push(node);
                scene.add(node);
            }

            // Line material for connections
            const lineMaterial = new THREE.LineBasicMaterial({
                color: colors.muted,
                transparent: true,
                opacity: 0.2
            });

            this.scene = {
                type: 'network',
                scene, camera, renderer,
                objects: nodes,
                lineMaterial: lineMaterial,
                lines: [],
                connectionDistance: connectionDistance,
                spread: spread
            };

            this.animateNetwork();
        }

        animateNetwork() {
            if (!this.scene || this.scene.type !== 'network') return;

            const nodes = this.scene.objects;
            const spread = this.scene.spread;

            // Move nodes
            nodes.forEach(node => {
                node.position.add(node.userData.velocity);

                // Bounce off boundaries
                ['x', 'y', 'z'].forEach(axis => {
                    const limit = axis === 'z' ? spread * 0.25 : spread * 0.5;
                    if (Math.abs(node.position[axis]) > limit) {
                        node.userData.velocity[axis] *= -1;
                    }
                });
            });

            // Remove old lines
            this.scene.lines.forEach(line => {
                this.scene.scene.remove(line);
                line.geometry.dispose();
            });
            this.scene.lines = [];

            // Create new connections
            const maxConnections = 50;
            let connectionCount = 0;

            for (let i = 0; i < nodes.length && connectionCount < maxConnections; i++) {
                for (let j = i + 1; j < nodes.length && connectionCount < maxConnections; j++) {
                    const distance = nodes[i].position.distanceTo(nodes[j].position);

                    if (distance < this.scene.connectionDistance) {
                        const geometry = new THREE.BufferGeometry().setFromPoints([
                            nodes[i].position,
                            nodes[j].position
                        ]);

                        const opacity = 0.2 * (1 - distance / this.scene.connectionDistance);
                        const material = new THREE.LineBasicMaterial({
                            color: this.scene.lineMaterial.color,
                            transparent: true,
                            opacity: opacity
                        });

                        const line = new THREE.Line(geometry, material);
                        this.scene.scene.add(line);
                        this.scene.lines.push(line);
                        connectionCount++;
                    }
                }
            }

            // Gentle camera rotation
            this.scene.camera.position.x = Math.sin(Date.now() * 0.0001) * 0.5;
            this.scene.camera.lookAt(0, 0, 0);

            this.scene.renderer.render(this.scene.scene, this.scene.camera);
            this.animationFrameId = requestAnimationFrame(() => this.animateNetwork());
        }

        // ========================================
        // SHARED METHODS
        // ========================================

        handleResize() {
            if (!this.canvas) return;

            this.canvas.width = window.innerWidth;
            this.canvas.height = window.innerHeight;

            if (this.scene && this.scene.camera) {
                this.scene.camera.aspect = window.innerWidth / window.innerHeight;
                this.scene.camera.updateProjectionMatrix();
                this.scene.renderer.setSize(window.innerWidth, window.innerHeight);
            }
        }

        handleThemeChange(theme) {
            console.log('Theme changed to:', theme, 'for animation:', this.animationType);

            if (!this.scene) return;

            const colors = this.getThemeColors();

            // Update background
            if (this.scene.scene.background) {
                this.scene.scene.background = new THREE.Color(colors.background);
            }

            // Update object colors based on animation type
            const colorArray = [colors.primary, colors.secondary, colors.accent];

            switch (this.scene.type) {
                case 'cubes':
                case 'geometric':
                    this.scene.objects.forEach((obj, i) => {
                        obj.material.color.setHex(colorArray[i % colorArray.length]);
                    });
                    break;

                case 'particles':
                case 'waves':
                    this.scene.objects[0].material.color.setHex(colors.primary);
                    break;

                case 'stars':
                    this.scene.objects[0].material.color.setHex(colors.muted);
                    break;

                case 'network':
                    this.scene.objects.forEach(node => {
                        node.material.color.setHex(colors.primary);
                    });
                    this.scene.lineMaterial.color.setHex(colors.muted);
                    break;
            }
        }

        destroy() {
            console.log('Cleaning up canvas animation:', this.animationType);

            if (this.animationFrameId) {
                cancelAnimationFrame(this.animationFrameId);
            }

            if (this.scene) {
                // Dispose geometries and materials
                this.scene.scene.traverse((object) => {
                    if (object.geometry) object.geometry.dispose();
                    if (object.material) {
                        if (Array.isArray(object.material)) {
                            object.material.forEach(m => m.dispose());
                        } else {
                            object.material.dispose();
                        }
                    }
                });

                // Dispose network lines
                if (this.scene.lines) {
                    this.scene.lines.forEach(line => {
                        line.geometry.dispose();
                        line.material.dispose();
                    });
                }

                this.scene.renderer.dispose();
                this.scene = null;
            }
        }
    }

    // Initialize
    window.canvasAnimations = new CanvasAnimations();

    // Cleanup on page unload
    window.addEventListener('beforeunload', () => {
        if (window.canvasAnimations) {
            window.canvasAnimations.destroy();
        }
    });

})();
