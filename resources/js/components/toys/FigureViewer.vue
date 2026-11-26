<script setup lang="ts">
import type { Material } from 'three';
import { onBeforeUnmount, onMounted, ref } from 'vue';

// A real 3D viewer for a figure: drag to spin, pinch or scroll to zoom.
// three.js is imported here, at mount, so it lands in its own chunk and is
// only downloaded once a figure is actually shown.

const props = defineProps<{
    src: string;
    label: string;
}>();

const box = ref<HTMLElement | null>(null);
const state = ref<'loading' | 'ready' | 'failed'>('loading');
let teardown: (() => void) | null = null;
let gone = false;

onMounted(async () => {
    try {
        const [THREE, { GLTFLoader }, { OrbitControls }] = await Promise.all([
            import('three'),
            import('three/examples/jsm/loaders/GLTFLoader.js'),
            import('three/examples/jsm/controls/OrbitControls.js'),
        ]);
        const el = box.value;

        if (gone || !el) {
            return;
        }

        const renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.domElement.setAttribute('aria-hidden', 'true');
        el.appendChild(renderer.domElement);

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(35, 1, 0.01, 100);

        // Black fur reads as a dark slate with a warm key and a violet rim.
        scene.add(new THREE.HemisphereLight(0xd9d4ff, 0x1a1420, 1.4));
        const key = new THREE.DirectionalLight(0xffc68a, 2.2);
        key.position.set(2, 3, 2.5);
        scene.add(key);
        const rim = new THREE.DirectionalLight(0x8b5cf6, 2.4);
        rim.position.set(-2.5, 1.5, -2.5);
        scene.add(rim);

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enablePan = false;
        controls.rotateSpeed = 0.8;

        const render = (): void => renderer.render(scene, camera);
        controls.addEventListener('change', render);

        const resize = (): void => {
            const w = el.clientWidth;
            const h = el.clientHeight;
            renderer.setSize(w, h, false);
            camera.aspect = w / Math.max(h, 1);
            camera.updateProjectionMatrix();
            render();
        };
        const observer = new ResizeObserver(resize);
        observer.observe(el);

        const gltf = await new GLTFLoader().loadAsync(props.src);

        if (gone) {
            observer.disconnect();
            controls.dispose();
            renderer.dispose();

            return;
        }

        // A model that brings its own look (texture or vertex colours) keeps
        // it; a bare mesh gets a dark slate, like black fur.
        const material = new THREE.MeshStandardMaterial({
            color: 0x3a3546,
            roughness: 0.62,
            metalness: 0.08,
        });
        const ownMaterials: Material[] = [];
        gltf.scene.traverse((node) => {
            if (!(node instanceof THREE.Mesh)) {
                return;
            }

            const mats: Material[] = Array.isArray(node.material)
                ? node.material
                : [node.material];
            const hasLook =
                node.geometry.hasAttribute('color') ||
                mats.some(
                    (m) =>
                        m instanceof THREE.MeshStandardMaterial &&
                        m.map !== null,
                );

            if (hasLook) {
                ownMaterials.push(...mats);
            } else {
                node.material = material;
            }
        });

        // Centre the figure and frame it.
        const bounds = new THREE.Box3().setFromObject(gltf.scene);
        const size = bounds.getSize(new THREE.Vector3());
        const centre = bounds.getCenter(new THREE.Vector3());
        gltf.scene.position.sub(centre);
        scene.add(gltf.scene);

        const radius = size.length() / 2;
        // Fit the whole figure, head to plinth, with a little room around it.
        const half = Math.tan(THREE.MathUtils.degToRad(35 / 2));
        const aspect = el.clientWidth / Math.max(el.clientHeight, 1);
        const distance =
            Math.max(size.y / 2 / half, size.x / 2 / (half * aspect)) * 1.12 +
            size.z / 2;
        // Straight on: the model's front (glTF +Z) faces the camera on load.
        camera.position.set(0, size.y * 0.05, distance);
        camera.near = distance / 100;
        camera.far = distance * 10;
        controls.minDistance = radius * 1.1;
        controls.maxDistance = distance * 2.5;
        controls.target.set(0, 0, 0);
        controls.update();
        resize();
        state.value = 'ready';

        teardown = () => {
            observer.disconnect();
            controls.dispose();
            gltf.scene.traverse((node) => {
                if (node instanceof THREE.Mesh) {
                    node.geometry.dispose();
                }
            });
            material.dispose();
            ownMaterials.forEach((m) => m.dispose());
            renderer.dispose();
            renderer.domElement.remove();
        };
    } catch {
        if (!gone) {
            state.value = 'failed';
        }
    }
});

onBeforeUnmount(() => {
    gone = true;
    teardown?.();
});
</script>

<template>
    <div class="viewer">
        <div
            ref="box"
            class="stage"
            role="img"
            :aria-label="`${label}, a 3D model you can spin`"
        ></div>
        <p v-if="state === 'loading'" class="status">Bringing it out...</p>
        <p v-else-if="state === 'failed'" class="status">
            The figure would not load. Try again later.
        </p>
    </div>
</template>

<style scoped>
.viewer {
    position: relative;
}

.stage {
    width: 100%;
    height: min(340px, 70vw);
    border-radius: 10px;
    background: radial-gradient(
        ellipse at 50% 40%,
        rgba(139, 92, 246, 0.18),
        transparent 70%
    );
    cursor: grab;
}

.stage:active {
    cursor: grabbing;
}

.stage :deep(canvas) {
    display: block;
    width: 100%;
    height: 100%;
    touch-action: none;
}

.status {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    margin: 0;
    color: #9590a8;
    font-size: 0.85rem;
    pointer-events: none;
}
</style>
