import {
    AmbientLight,
    Box3,
    CapsuleGeometry,
    CylinderGeometry,
    DirectionalLight,
    Group,
    HemisphereLight,
    Mesh,
    MeshStandardMaterial,
    PerspectiveCamera,
    Scene,
    SRGBColorSpace,
    TorusGeometry,
    Vector3,
    WebGLRenderer,
    ACESFilmicToneMapping,
} from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';

/**
 * Stylised, original 3D headsets: not the manufacturer's models, just the
 * shapes that tell the two apart. The front of the headset faces +Z.
 */
const MODELS = {
    'quest-2': {
        body: { width: 1.9, height: 1.05, depth: 0.78, radius: 0.3 },
        shell: 0xf2f3f7,
        strap: 0xe4e5ec,
        front: (group, body, materials) => {
            // Four tracking cameras, one in each front corner.
            for (const x of [-1, 1]) {
                for (const y of [-1, 1]) {
                    const camera = new Mesh(new CylinderGeometry(0.065, 0.065, 0.03, 32), materials.sensor);
                    camera.rotation.x = Math.PI / 2;
                    camera.position.set(x * (body.width / 2 - 0.2), y * (body.height / 2 - 0.2), body.depth / 2 + 0.005);
                    group.add(camera);
                }
            }
        },
    },
    'quest-3': {
        body: { width: 1.85, height: 1.0, depth: 0.6, radius: 0.28 },
        shell: 0xf6f6f9,
        strap: 0x8d90a0,
        front: (group, body, materials) => {
            // Three vertical sensor pods across the front.
            for (const x of [-0.55, 0, 0.55]) {
                const pod = new Mesh(new CapsuleGeometry(0.1, 0.26, 8, 24), materials.sensor);
                pod.scale.z = 0.35;
                pod.position.set(x, 0, body.depth / 2 + 0.01);
                group.add(pod);
            }
        },
    },
};

export function buildHeadset(key) {
    const spec = MODELS[key];
    const { body } = spec;
    const group = new Group();

    const materials = {
        shell: new MeshStandardMaterial({ color: spec.shell, roughness: 0.45, metalness: 0.05 }),
        sensor: new MeshStandardMaterial({ color: 0x15161d, roughness: 0.15, metalness: 0.4 }),
        foam: new MeshStandardMaterial({ color: 0x2a2c36, roughness: 0.95 }),
        strap: new MeshStandardMaterial({ color: spec.strap, roughness: 0.8 }),
    };

    group.add(new Mesh(new RoundedBoxGeometry(body.width, body.height, body.depth, 6, body.radius), materials.shell));
    spec.front(group, body, materials);

    // Facial interface behind the shell.
    const foam = new Mesh(new RoundedBoxGeometry(body.width * 0.9, body.height * 0.86, 0.3, 4, 0.14), materials.foam);
    foam.position.z = -body.depth / 2 - 0.1;
    group.add(foam);

    // Side strap going round the back of the head.
    const sideStrap = new Mesh(new TorusGeometry(1, 0.05, 16, 96, Math.PI), materials.strap);
    sideStrap.rotation.x = -Math.PI / 2;
    sideStrap.scale.set(body.width / 2 + 0.02, 1.35, 1);
    sideStrap.position.z = -body.depth / 2 + 0.05;
    group.add(sideStrap);

    // Top strap over the head.
    const topStrap = new Mesh(new TorusGeometry(1, 0.045, 16, 64, Math.PI / 2), materials.strap);
    topStrap.rotation.y = Math.PI / 2;
    topStrap.scale.set(1.35, 0.75, 1);
    topStrap.position.set(0, body.height / 2 - 0.75, -body.depth / 2 + 0.05);
    group.add(topStrap);

    return group;
}

/**
 * Render a rotating headset into the given element.
 *
 * @returns {() => void} A function that stops rendering and frees the GPU memory.
 */
export function mountHeadset(container, key) {
    if (!MODELS[key]) {
        throw new Error(`Unknown headset model: ${key}`);
    }

    const renderer = new WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.domElement.classList.add('size-full', 'cursor-grab', 'active:cursor-grabbing');
    renderer.domElement.setAttribute('aria-hidden', 'true');
    container.append(renderer.domElement);

    const scene = new Scene();
    const camera = new PerspectiveCamera(32, 1, 0.1, 50);
    camera.position.set(3.3, 1.5, 4.9);

    scene.add(new HemisphereLight(0xffffff, 0x444466, 1.4));
    scene.add(new AmbientLight(0xffffff, 0.25));
    const keyLight = new DirectionalLight(0xffffff, 2.2);
    keyLight.position.set(3, 4, 5);
    scene.add(keyLight);
    // Rim lights in the lens colours.
    const violet = new DirectionalLight(0x7c5cff, 2.5);
    violet.position.set(-4, 1, -3);
    scene.add(violet);
    const cyan = new DirectionalLight(0x22d3ee, 2);
    cyan.position.set(4, -1, -2);
    scene.add(cyan);

    // Centre the headset, strap included, so it spins in place.
    const headset = buildHeadset(key);
    headset.position.sub(new Box3().setFromObject(headset).getCenter(new Vector3()));
    scene.add(headset);

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableZoom = false;
    controls.enablePan = false;
    controls.enableDamping = true;
    controls.autoRotate = !reduceMotion;
    controls.autoRotateSpeed = 2.4;
    controls.minPolarAngle = Math.PI / 4;
    controls.maxPolarAngle = (Math.PI * 3) / 4;

    const resize = () => {
        const { clientWidth: width, clientHeight: height } = container;
        if (width === 0 || height === 0) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    };
    const observer = new ResizeObserver(resize);
    observer.observe(container);
    resize();

    let frame;
    const render = () => {
        frame = requestAnimationFrame(render);
        controls.update();
        renderer.render(scene, camera);
    };
    render();

    return () => {
        cancelAnimationFrame(frame);
        observer.disconnect();
        controls.dispose();
        scene.traverse((object) => {
            object.geometry?.dispose();
            object.material?.dispose();
        });
        renderer.dispose();
        renderer.domElement.remove();
    };
}
