import {
    ACESFilmicToneMapping,
    Box3,
    CanvasTexture,
    CapsuleGeometry,
    CircleGeometry,
    CylinderGeometry,
    DirectionalLight,
    ExtrudeGeometry,
    Group,
    HemisphereLight,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    PerspectiveCamera,
    PlaneGeometry,
    PMREMGenerator,
    Scene,
    Shape,
    SphereGeometry,
    SRGBColorSpace,
    TorusGeometry,
    Vector3,
    WebGLRenderer,
} from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';

/*
 * Stylised, original 3D headsets: not the manufacturer's models, just the
 * shapes and details that tell the two apart. Units are roughly decimetres;
 * the front of the headset faces +Z and the wearer looks towards +Z.
 */

const hasDocument = typeof document !== 'undefined';

/* ------------------------------------------------------------------ */
/* Geometry helpers                                                   */
/* ------------------------------------------------------------------ */

function roundedRect(width, height, radius) {
    const x = -width / 2;
    const y = -height / 2;
    const shape = new Shape();
    shape.moveTo(x + radius, y);
    shape.lineTo(x + width - radius, y);
    shape.quadraticCurveTo(x + width, y, x + width, y + radius);
    shape.lineTo(x + width, y + height - radius);
    shape.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
    shape.lineTo(x + radius, y + height);
    shape.quadraticCurveTo(x, y + height, x, y + height - radius);
    shape.lineTo(x, y + radius);
    shape.quadraticCurveTo(x, y, x + radius, y);
    return shape;
}

/** Outline of the face opening: a rounded rectangle with a notch for the nose. */
function faceOutline(width, height, radius, noseWidth, noseHeight, path = new Shape()) {
    const x = -width / 2;
    const y = -height / 2;
    path.moveTo(x + radius, y);
    path.lineTo(-noseWidth / 2, y);
    path.quadraticCurveTo(-noseWidth / 4, y + noseHeight, 0, y + noseHeight);
    path.quadraticCurveTo(noseWidth / 4, y + noseHeight, noseWidth / 2, y);
    path.lineTo(x + width - radius, y);
    path.quadraticCurveTo(x + width, y, x + width, y + radius);
    path.lineTo(x + width, y + height - radius);
    path.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
    path.lineTo(x + radius, y + height);
    path.quadraticCurveTo(x, y + height, x, y + height - radius);
    path.lineTo(x, y + radius);
    path.quadraticCurveTo(x, y, x + radius, y);
    return path;
}

/** A solid with softly bevelled edges, centred on the origin, depth along Z. */
function bevelled(shape, depth, bevel, segments = 8) {
    const geometry = new ExtrudeGeometry(shape, {
        depth: Math.max(depth - bevel * 2, 0.001),
        bevelEnabled: true,
        bevelThickness: bevel,
        bevelSize: bevel,
        bevelSegments: segments,
        curveSegments: 32,
    });
    geometry.center();
    return geometry;
}

function cylinderFacing(radius, height, axis, material, segments = 40) {
    const mesh = new Mesh(new CylinderGeometry(radius, radius, height, segments), material);
    if (axis === 'z') mesh.rotation.x = Math.PI / 2;
    if (axis === 'x') mesh.rotation.z = Math.PI / 2;
    return mesh;
}

function at(mesh, x, y, z) {
    mesh.position.set(x, y, z);
    return mesh;
}

/* ------------------------------------------------------------------ */
/* Textures (browser only)                                            */
/* ------------------------------------------------------------------ */

/** Concentric grooves of a Fresnel lens. */
function fresnelTexture() {
    if (!hasDocument) return null;
    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const context = canvas.getContext('2d');
    const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
    gradient.addColorStop(0, '#3a3f5c');
    gradient.addColorStop(1, '#0c0d16');
    context.fillStyle = gradient;
    context.fillRect(0, 0, size, size);
    for (let radius = 10; radius < size / 2; radius += 7) {
        context.strokeStyle = `rgba(160, 190, 255, ${0.08 + (radius / size) * 0.25})`;
        context.lineWidth = 1.2;
        context.beginPath();
        context.arc(size / 2, size / 2, radius, 0, Math.PI * 2);
        context.stroke();
    }
    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/** Soft round shadow under the model. */
function shadowTexture() {
    if (!hasDocument) return null;
    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = size;
    const context = canvas.getContext('2d');
    const gradient = context.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
    gradient.addColorStop(0, 'rgba(26, 34, 51, 0.45)');
    gradient.addColorStop(0.6, 'rgba(26, 34, 51, 0.12)');
    gradient.addColorStop(1, 'rgba(26, 34, 51, 0)');
    context.fillStyle = gradient;
    context.fillRect(0, 0, size, size);
    return new CanvasTexture(canvas);
}

/* ------------------------------------------------------------------ */
/* Materials                                                          */
/* ------------------------------------------------------------------ */

function createMaterials(spec) {
    return {
        shell: new MeshPhysicalMaterial({ color: spec.shell, roughness: 0.32, clearcoat: 0.6, clearcoatRoughness: 0.25 }),
        trim: new MeshPhysicalMaterial({ color: spec.trim, roughness: 0.45, clearcoat: 0.3 }),
        glass: new MeshPhysicalMaterial({ color: 0x07080d, roughness: 0.05, metalness: 0.3, clearcoat: 1, clearcoatRoughness: 0.02 }),
        sensor: new MeshPhysicalMaterial({ color: 0x14151c, roughness: 0.2, metalness: 0.2, clearcoat: 1, clearcoatRoughness: 0.08 }),
        lensRing: new MeshStandardMaterial({ color: 0x3b3e4c, roughness: 0.35, metalness: 0.7 }),
        port: new MeshStandardMaterial({ color: 0x0b0b10, roughness: 0.8 }),
        button: new MeshPhysicalMaterial({ color: spec.trim, roughness: 0.4, clearcoat: 0.5 }),
        foam: new MeshStandardMaterial({ color: 0x2b2d37, roughness: 1 }),
        interior: new MeshStandardMaterial({ color: 0x1a1b22, roughness: 0.9 }),
        strap: new MeshPhysicalMaterial({
            color: spec.strap,
            roughness: spec.fabricStrap ? 0.95 : 0.5,
            sheen: spec.fabricStrap ? 1 : 0,
            sheenRoughness: 0.6,
            sheenColor: 0xffffff,
            clearcoat: spec.fabricStrap ? 0 : 0.3,
        }),
        led: new MeshBasicMaterial({ color: 0x7dffb0 }),
        fresnel: new MeshPhysicalMaterial({ map: fresnelTexture(), roughness: 0.15, clearcoat: 1, clearcoatRoughness: 0.05 }),
    };
}

/* ------------------------------------------------------------------ */
/* Headset parts                                                      */
/* ------------------------------------------------------------------ */

function addShell(group, body, materials) {
    const shell = new Mesh(bevelled(roundedRect(body.width, body.height, body.radius), body.depth, body.bevel), materials.shell);
    group.add(shell);

    // Dark interior behind the lenses.
    const interior = new Mesh(bevelled(roundedRect(body.width * 0.9, body.height * 0.82, body.radius * 0.8), 0.04, 0.01), materials.interior);
    interior.position.z = -body.depth / 2 - 0.015;
    group.add(interior);
}

function addFacialInterface(group, body, materials) {
    const width = body.width * 0.92;
    const height = body.height * 0.88;
    const outline = faceOutline(width, height, body.radius * 0.85, 0.42, 0.22);
    outline.holes.push(faceOutline(width - 0.2, height - 0.16, body.radius * 0.6, 0.36, 0.2));

    const foam = new Mesh(bevelled(outline, 0.3, 0.06, 6), materials.foam);
    foam.position.z = -body.depth / 2 - 0.17;
    group.add(foam);
}

function addLenses(group, body, materials, type) {
    for (const side of [-1, 1]) {
        const x = side * 0.33;
        const z = -body.depth / 2 - 0.04;

        const ring = new Mesh(new TorusGeometry(0.205, 0.022, 16, 48), materials.lensRing);
        group.add(at(ring, x, 0.02, z));

        const lens = new Mesh(new CircleGeometry(0.2, 48), type === 'fresnel' ? materials.fresnel : materials.glass);
        lens.rotation.y = Math.PI;
        group.add(at(lens, x, 0.02, z - 0.001));
    }
}

/** A tracking camera: dark housing, metal ring and glossy lens. */
function addCamera(group, x, y, z, materials, radius = 0.07) {
    group.add(at(cylinderFacing(radius, 0.03, 'z', materials.sensor), x, y, z));
    group.add(at(new Mesh(new TorusGeometry(radius * 0.62, radius * 0.12, 12, 32), materials.lensRing), x, y, z + 0.016));
    const lens = new Mesh(new SphereGeometry(radius * 0.5, 24, 12, 0, Math.PI * 2, 0, Math.PI / 2), materials.glass);
    lens.rotation.x = Math.PI / 2;
    lens.scale.y = 0.45;
    group.add(at(lens, x, y, z + 0.014));
}

function addSidePorts(group, body, materials, { powerSide }) {
    const halfWidth = body.width / 2;

    // Power button on one side, with a status LED next to it.
    const power = new Mesh(new CapsuleGeometry(0.025, 0.12, 6, 16), materials.button);
    power.rotation.x = Math.PI / 2;
    group.add(at(power, powerSide * (halfWidth + 0.005), 0.05, 0.08));
    group.add(at(new Mesh(new SphereGeometry(0.014, 12, 8), materials.led), powerSide * (halfWidth + 0.004), -0.07, 0.12));

    // USB-C port on the other side.
    const usb = new Mesh(new RoundedBoxGeometry(0.02, 0.05, 0.13, 3, 0.01), materials.port);
    group.add(at(usb, -powerSide * (halfWidth + 0.002), 0, 0.02));

    // Headphone jack on both sides, underneath.
    for (const side of [-1, 1]) {
        group.add(at(cylinderFacing(0.022, 0.02, 'y', materials.port), side * (halfWidth - 0.18), -body.height / 2 - 0.002, -0.05));
    }

    // Volume rocker underneath, on the right.
    const volume = new Mesh(new CapsuleGeometry(0.022, 0.16, 6, 16), materials.button);
    volume.rotation.z = Math.PI / 2;
    group.add(at(volume, halfWidth - 0.45, -body.height / 2 - 0.012, 0.05));
}

function addStraps(group, body, materials, spec) {
    const halfWidth = body.width / 2;
    const backZ = -body.depth / 2;

    // Rigid arms from the sides of the headset towards the back.
    for (const side of [-1, 1]) {
        const arm = new Mesh(new RoundedBoxGeometry(0.07, 0.15, 0.75, 4, 0.03), materials.trim);
        arm.rotation.y = side * -0.08;
        group.add(at(arm, side * (halfWidth + 0.02), 0, backZ - 0.32));

        // Hinge where the arm meets the headset.
        group.add(at(cylinderFacing(0.06, 0.1, 'x', materials.trim), side * (halfWidth - 0.01), 0, backZ + 0.02));

        // Slider to adjust the strap length.
        const slider = new Mesh(new RoundedBoxGeometry(0.06, 0.2, 0.16, 3, 0.025), materials.trim);
        group.add(at(slider, side * (halfWidth + 0.06), 0, backZ - 0.78));
    }

    // Back strap round the head: a flat band.
    const back = new Mesh(new TorusGeometry(1, 0.045, 16, 120, Math.PI), materials.strap);
    back.rotation.x = -Math.PI / 2;
    back.scale.set(halfWidth + 0.06, 1.05, spec.fabricStrap ? 2.6 : 1.6);
    group.add(at(back, 0, 0, backZ - 0.7));

    // Top strap over the head.
    const top = new Mesh(new TorusGeometry(1, 0.04, 16, 64, Math.PI / 2), materials.strap);
    top.rotation.y = Math.PI / 2;
    top.scale.set(1.75, 0.72, spec.fabricStrap ? 2.4 : 1.8);
    group.add(at(top, 0, body.height / 2 - 0.74, backZ + 0.02));

    // Rear piece where the straps meet.
    if (spec.rearPiece) {
        const rear = new Mesh(bevelled(roundedRect(0.42, 0.42, 0.18), 0.06, 0.02), materials.trim);
        group.add(at(rear, 0, 0.02, backZ - 1.75));
    }
}

/* ------------------------------------------------------------------ */
/* Controllers                                                        */
/* ------------------------------------------------------------------ */

/**
 * A Touch controller. hand is 1 for the right one and -1 for the left one,
 * which is its mirror image: thumbstick on the other side, ring facing out.
 */
function buildController(materials, { ring, hand = 1 }) {
    const controller = new Group();

    // Grip.
    const grip = new Mesh(new CapsuleGeometry(0.09, 0.34, 8, 24), materials.trim);
    grip.rotation.x = 0.35;
    controller.add(at(grip, 0, -0.18, 0.04));

    // Head with the face buttons.
    const head = new Mesh(bevelled(roundedRect(0.3, 0.26, 0.12), 0.12, 0.04), materials.trim);
    head.rotation.x = -Math.PI / 2 + 0.25;
    controller.add(at(head, 0, 0.08, -0.03));

    const face = new Group();
    face.rotation.x = 0.25;
    face.position.set(0, 0.145, -0.03);
    // Thumbstick.
    face.add(at(new Mesh(new CylinderGeometry(0.015, 0.02, 0.05, 16), materials.sensor), -0.05 * hand, 0.02, 0.02));
    face.add(at(new Mesh(new CylinderGeometry(0.045, 0.045, 0.02, 24), materials.sensor), -0.05 * hand, 0.05, 0.02));
    // Face buttons: A and B on the right controller, X and Y on the left one.
    face.add(at(new Mesh(new CylinderGeometry(0.026, 0.026, 0.02, 24), materials.sensor), 0.06 * hand, 0.005, 0.06));
    face.add(at(new Mesh(new CylinderGeometry(0.026, 0.026, 0.02, 24), materials.sensor), 0.07 * hand, 0.005, -0.02));
    // Menu button, smaller, below the thumbstick.
    face.add(at(new Mesh(new CylinderGeometry(0.014, 0.014, 0.015, 16), materials.sensor), -0.02 * hand, 0.005, 0.085));
    controller.add(face);

    // Trigger.
    const trigger = new Mesh(new CapsuleGeometry(0.03, 0.07, 6, 12), materials.sensor);
    trigger.rotation.x = 0.9;
    controller.add(at(trigger, 0, 0.0, 0.13));

    // Grip button on the inner side of the handle.
    const gripButton = new Mesh(new CapsuleGeometry(0.025, 0.08, 6, 12), materials.sensor);
    gripButton.rotation.x = 0.35;
    controller.add(at(gripButton, -0.075 * hand, -0.14, 0.06));

    if (ring) {
        // Tracking ring looping over the hand (Quest 2 Touch).
        const trackingRing = new Mesh(new TorusGeometry(0.21, 0.032, 16, 64), materials.trim);
        trackingRing.rotation.set(0.15, 0, 0.35 * hand);
        controller.add(at(trackingRing, 0.06 * hand, 0.12, -0.1));
    }

    return controller;
}

/* ------------------------------------------------------------------ */
/* Models                                                             */
/* ------------------------------------------------------------------ */

const MODELS = {
    'quest-2': {
        body: { width: 1.92, height: 1.06, depth: 0.78, radius: 0.34, bevel: 0.12 },
        shell: 0xf1f2f6,
        trim: 0xe9eaf0,
        strap: 0xeceef3,
        fabricStrap: false,
        rearPiece: true,
        lens: 'fresnel',
        powerSide: 1,
        ringController: true,
        front(group, body, materials) {
            // Four tracking cameras, one in each front corner.
            const z = body.depth / 2 + 0.005;
            for (const x of [-1, 1]) {
                for (const y of [-1, 1]) {
                    addCamera(group, x * (body.width / 2 - 0.2), y * (body.height / 2 - 0.19), z, materials);
                }
            }
        },
    },
    'quest-3': {
        body: { width: 1.86, height: 1.0, depth: 0.58, radius: 0.36, bevel: 0.14 },
        shell: 0xf7f7fa,
        trim: 0xe3e4ea,
        strap: 0x7f8293,
        fabricStrap: true,
        rearPiece: false,
        lens: 'pancake',
        powerSide: -1,
        ringController: false,
        front(group, body, materials) {
            const z = body.depth / 2 + 0.01;

            // Three vertical sensor pods across the front.
            for (const x of [-0.56, 0, 0.56]) {
                const pod = new Mesh(new CapsuleGeometry(0.11, 0.3, 10, 32), materials.sensor);
                pod.scale.z = 0.32;
                group.add(at(pod, x, 0, z));
            }

            // Outer pods: a colour camera and a tracking camera each.
            for (const x of [-0.56, 0.56]) {
                addCamera(group, x, 0.11, z + 0.03, materials, 0.06);
                addCamera(group, x, -0.11, z + 0.03, materials, 0.05);
            }

            // Centre pod: depth sensor and infrared emitter.
            addCamera(group, 0, 0.08, z + 0.03, materials, 0.045);
            group.add(at(new Mesh(new SphereGeometry(0.02, 12, 8), materials.lensRing), 0, -0.1, z + 0.035));
        },
    },
};

/**
 * Build the headset and its two controllers.
 *
 * @param {'quest-2'|'quest-3'} key
 */
export function buildHeadset(key) {
    const spec = MODELS[key];
    if (!spec) {
        throw new Error(`Unknown headset model: ${key}`);
    }

    const materials = createMaterials(spec);
    const model = new Group();

    const headset = new Group();
    addShell(headset, spec.body, materials);
    spec.front(headset, spec.body, materials);
    addFacialInterface(headset, spec.body, materials);
    addLenses(headset, spec.body, materials, spec.lens);
    addSidePorts(headset, spec.body, materials, spec);
    addStraps(headset, spec.body, materials, spec);
    model.add(headset);

    // Right and left controller, one on each side, turned slightly inwards.
    for (const hand of [1, -1]) {
        const controller = buildController(materials, { ring: spec.ringController, hand });
        controller.position.set(hand * (spec.body.width / 2 + 0.5), -0.45, 0.55);
        controller.rotation.y = -0.55 * hand;
        controller.scale.setScalar(1.3);
        model.add(controller);
    }

    return model;
}

/**
 * Render a rotating headset into the given element.
 *
 * @param {HTMLElement} container
 * @param {'quest-2'|'quest-3'} key
 * @param {{ interactive?: boolean, autoRotateSpeed?: number }} [options]
 *   interactive: whether it can be turned by dragging (default true).
 * @returns {() => void} A function that stops rendering and frees the GPU memory.
 */
export function mountHeadset(container, key, { interactive = true, autoRotateSpeed = 1.8 } = {}) {
    const renderer = new WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.domElement.classList.add('size-full');
    if (interactive) {
        renderer.domElement.classList.add('cursor-grab', 'active:cursor-grabbing');
    }
    renderer.domElement.setAttribute('aria-hidden', 'true');
    container.append(renderer.domElement);

    const scene = new Scene();

    // Soft studio reflections.
    const pmrem = new PMREMGenerator(renderer);
    const environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = environment;

    scene.add(new HemisphereLight(0xffffff, 0x444466, 0.6));
    const keyLight = new DirectionalLight(0xffffff, 1.6);
    keyLight.position.set(3, 5, 5);
    scene.add(keyLight);
    // Rim lights in biro blue and highlighter yellow.
    const violet = new DirectionalLight(0x2340b8, 2.2);
    violet.position.set(-5, 1.5, -4);
    scene.add(violet);
    const cyan = new DirectionalLight(0xffe45c, 1.4);
    cyan.position.set(5, -1, -3);
    scene.add(cyan);

    // Centre the model so it spins in place.
    const model = buildHeadset(key);
    const bounds = new Box3().setFromObject(model);
    model.position.sub(bounds.getCenter(new Vector3()));
    scene.add(model);

    const sphereRadius = bounds.getSize(new Vector3()).length() / 2;

    // Soft shadow under the model.
    const shadow = new Mesh(
        new PlaneGeometry(sphereRadius * 2.2, sphereRadius * 2.2),
        new MeshBasicMaterial({ map: shadowTexture(), transparent: true, depthWrite: false }),
    );
    shadow.rotation.x = -Math.PI / 2;
    shadow.position.y = -(bounds.max.y - bounds.min.y) / 2 - 0.08;
    scene.add(shadow);

    // Frame the whole model whatever its size.
    const camera = new PerspectiveCamera(30, 1, 0.1, 100);
    const distance = sphereRadius / Math.sin((camera.fov * Math.PI) / 360);
    camera.position.copy(new Vector3(0.55, 0.3, 0.8).normalize().multiplyScalar(distance * 1.02));

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableZoom = false;
    controls.enablePan = false;
    controls.enableDamping = true;
    controls.autoRotate = !reduceMotion;
    controls.autoRotateSpeed = autoRotateSpeed;
    if (!interactive) {
        // Spin only: leave touches to page scrolling.
        controls.enabled = false;
        renderer.domElement.style.touchAction = 'auto';
    }
    controls.minPolarAngle = Math.PI / 5;
    controls.maxPolarAngle = Math.PI / 1.9;

    const resize = () => {
        const { clientWidth: width, clientHeight: height } = container;
        if (width === 0 || height === 0) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        // On narrow views, pull back so the model still fits horizontally.
        const fit = camera.aspect < 1 ? 1 / camera.aspect : 1;
        camera.position.setLength(distance * 1.02 * fit);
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
            object.material?.map?.dispose();
            object.material?.dispose();
        });
        environment.dispose();
        pmrem.dispose();
        renderer.dispose();
        renderer.domElement.remove();
    };
}
