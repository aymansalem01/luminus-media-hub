"use client";

// Storyboard 3D stage (Wonder-Unit-Storyboarder style "shot generator").
// Real CC0 characters (Quaternius) + props, posed via skeleton presets — no rigging UI.
// Frame with a lens camera, snapshot → the frame's image. The full setup is saved
// as JSON so frames stay re-editable. Board look = white paper + outlined subjects.

import { useEffect, useRef, useState } from "react";
import * as THREE from "three";
import { TransformControls } from "three/examples/jsm/controls/TransformControls.js";
import { GLTFLoader } from "three/examples/jsm/loaders/GLTFLoader.js";
import * as SkeletonUtils from "three/examples/jsm/utils/SkeletonUtils.js";
import { X, Camera as CamIcon, Trash2, User, RotateCw, Copy, Move, RefreshCcw, Undo2, Redo2, HelpCircle } from "lucide-react";

export type StageEntity = {
  id: string;
  kind: "figure" | "prop";
  model?: string;           // character model id when kind=figure
  prop?: string;            // prop id when kind=prop
  pose?: string;            // pose preset when kind=figure
  name?: string;            // floating label (cast name)
  color?: string;
  x: number; z: number; rotY: number; scale: number;
  // free rotation (optional — set once the user rotates off the Y axis, e.g. mid-air flips)
  rotX?: number; rotZ?: number;
  y?: number;               // lift off the ground (jumps, falls)
  // per-axis scale (optional — set by the scale gizmo; fall back to uniform `scale`)
  sx?: number; sy?: number; sz?: number;
};
export type StageCamera = { angle: number; dist: number; height: number; focal: number; tx: number; ty: number; tz: number };
export type Scene3D = { entities: StageEntity[]; camera: StageCamera; look?: "board" | "color" };

// ── asset manifests (all CC0: Quaternius characters, Quaternius packs via showcase) ──
const CHARACTERS = [
  { id: "man-casual",       label: "Man" },
  { id: "man-suit",         label: "Man·Suit" },
  { id: "man-worker",       label: "Man·Worker" },
  { id: "man-adventurer",   label: "Man·Adv" },
  { id: "woman-casual",     label: "Woman" },
  { id: "woman-suit",       label: "Woman·Suit" },
  { id: "woman-formal",     label: "Woman·Formal" },
  { id: "woman-adventurer", label: "Woman·Adv" },
];
// s = real-world size (metres) of the model's LARGEST dimension → every prop is
// scaled to sit correctly next to a 1.75 m person. Using the largest dimension
// (not height) keeps low-but-large items like beds/sofas at the right footprint.
const PROP_MODELS = [
  { id: "chair",       label: "chair",       s: 0.9 },
  { id: "armchair",    label: "armchair",    s: 1.0 },
  { id: "sofa",        label: "sofa",        s: 2.0 },
  { id: "table-round", label: "table",       s: 1.2 },
  { id: "bed-single",  label: "bed",         s: 2.0 },
  { id: "bed-king",    label: "bed·king",    s: 2.15 },
  { id: "bookshelf",   label: "shelf",       s: 1.9 },
  { id: "door",        label: "door",        s: 2.05 },
  { id: "fridge",      label: "fridge",      s: 1.75 },
  { id: "streetlight", label: "streetlight", s: 4.5 },
  { id: "tree",        label: "tree",        s: 5.5 },
];
const PROP_S: Record<string, number> = Object.fromEntries(PROP_MODELS.map((p) => [p.id, p.s]));
const PRIMITIVES = [
  { id: "cube", label: "cube" },
  { id: "wall", label: "wall" },
];
const POSES = ["stand", "walk", "run", "sit", "point", "handsup", "phone", "lie"] as const;
const FOCALS = [18, 24, 35, 50, 85, 135, 200, 300, 500];
const FIG_COLORS = ["#6b93c9", "#c96b6b", "#6bc98f", "#c9b46b", "#9b6bc9", "#c9c9c9"];
const DEFAULT_CAM: StageCamera = { angle: 0, dist: 6, height: 1.6, focal: 35, tx: 0, ty: 1.1, tz: 0 };

function uid() { return Math.random().toString(36).slice(2, 10); }

// ── GLB cache (module-level: loaded once per app run) ───────────────────────
const glbCache = new Map<string, THREE.Group>();
let glbLoading: Promise<void> | null = null;
function loadAllModels(): Promise<void> {
  if (glbLoading) return glbLoading;
  const loader = new GLTFLoader();
  const jobs: Promise<void>[] = [];
  for (const c of CHARACTERS) jobs.push(loader.loadAsync(`/atheer-assets/models/characters/${c.id}.glb`).then((g) => { glbCache.set(`char:${c.id}`, g.scene); }).catch(() => {}));
  for (const p of PROP_MODELS) jobs.push(loader.loadAsync(`/atheer-assets/models/props/${p.id}.glb`).then((g) => { glbCache.set(`prop:${p.id}`, g.scene); }).catch(() => {}));
  glbLoading = Promise.all(jobs).then(() => {});
  return glbLoading;
}

// ── skeleton pose presets ────────────────────────────────────────────────────
// Robust against any rig orientation: the body's axes are MEASURED from the
// skeleton (right = shoulderL→shoulderR, forward derived), and all rotations
// happen around those axes — no assumptions about how a model was authored.
function rotAxisW(root: THREE.Object3D, bone: THREE.Object3D | undefined | null, axis: THREE.Vector3, deg: number) {
  if (!bone || !bone.parent) return;
  root.updateMatrixWorld(true);
  const qw = new THREE.Quaternion().setFromAxisAngle(axis.clone().normalize(), THREE.MathUtils.degToRad(deg));
  const pq = new THREE.Quaternion();
  bone.parent.getWorldQuaternion(pq);
  const ql = pq.clone().invert().multiply(qw).multiply(pq);
  bone.quaternion.premultiply(ql);
}

// rotate a bone so its direction (bone→first child) moves toward targetDir, capped at maxDeg
function aimBone(root: THREE.Object3D, bone: THREE.Object3D | undefined | null, targetDir: THREE.Vector3, maxDeg: number) {
  if (!bone || !bone.children.length) return;
  root.updateMatrixWorld(true);
  const from = new THREE.Vector3(), to = new THREE.Vector3();
  bone.getWorldPosition(from);
  bone.children[0].getWorldPosition(to);
  const dir = to.sub(from).normalize();
  const t = targetDir.clone().normalize();
  const dot = THREE.MathUtils.clamp(dir.dot(t), -1, 1);
  const full = THREE.MathUtils.radToDeg(Math.acos(dot));
  if (full < 1) return;
  const axis = dir.clone().cross(t);
  if (axis.lengthSq() < 1e-8) return;
  rotAxisW(root, bone, axis, Math.min(full, maxDeg));
}

// Pose the BONES only (no wrapper mutations — the wrapper is adjusted once by the
// caller AFTER every rig is posed, so fill + outline rigs can never diverge).
// Returns the measured body-right axis for the caller's wrapper adjustments.
function poseBones(root: THREE.Object3D, pose: string): THREE.Vector3 {
  // GLTFLoader sanitizes node names ("UpperArm.L" → "UpperArmL") — try both forms
  const b = (n: string) => root.getObjectByName(n) ?? root.getObjectByName(n.split(".").join("")) ?? root.getObjectByName(n.split(".").join("_"));
  const armL = b("UpperArm.L"), armR = b("UpperArm.R");
  const fArmL = b("LowerArm.L"), fArmR = b("LowerArm.R");
  const legL = b("UpperLeg.L"), legR = b("UpperLeg.R");
  const shinL = b("LowerLeg.L"), shinR = b("LowerLeg.R");
  const chest = b("Chest");
  const shL = b("Shoulder.L"), shR = b("Shoulder.R");

  // measured body axes
  root.updateMatrixWorld(true);
  const pL = new THREE.Vector3(), pR = new THREE.Vector3();
  (shL ?? armL)?.getWorldPosition(pL);
  (shR ?? armR)?.getWorldPosition(pR);
  const right = pR.clone().sub(pL);
  right.y = 0;
  if (right.lengthSq() < 1e-8) right.set(1, 0, 0);
  right.normalize();
  const up = new THREE.Vector3(0, 1, 0);
  const fwd = up.clone().cross(right).normalize();
  const down = up.clone().negate();

  // swing forward/back around the body-right axis (+deg = forward)
  const swing = (bone: THREE.Object3D | undefined | null, deg: number) => rotAxisW(root, bone, right, deg);

  // base: bring T-pose arms down to the sides (aim measures the real rest direction)
  if (pose !== "handsup") { aimBone(root, armL, down, 74); aimBone(root, armR, down, 74); }

  switch (pose) {
    case "walk":
      // arms counter the legs: left leg forward ↔ right arm forward
      swing(armL, -26); swing(armR, 26);
      swing(legL, 26); swing(legR, -22);
      swing(shinR, -26);
      break;
    case "run":
      // left arm swings well back (mirrors the walk's counter-swing, amplified)
      swing(armL, -62); swing(armR, 52);
      swing(fArmL, 30); swing(fArmR, 75);
      swing(legL, 52); swing(legR, -42);
      swing(shinR, -78);
      swing(chest, 12);
      break;
    case "sit":
      swing(legL, 84); swing(legR, 84);
      swing(shinL, -84); swing(shinR, -84);
      swing(armL, 16); swing(armR, 16);
      break;
    case "point":
      aimBone(root, armR, fwd, 100);
      break;
    case "handsup":
      aimBone(root, armL, up, 160); aimBone(root, armR, up, 160);
      break;
    case "phone":
      swing(armR, 12);
      aimBone(root, fArmR, up.clone().add(right.clone().multiplyScalar(-0.35)), 150);
      break;
  }
  return right;
}

// pose-group adjustments — applied to an INNER group so the outer wrapper's
// transform stays purely entity-driven (free user rotation composes cleanly)
function poseWrapper(poseGroup: THREE.Group, pose: string, right: THREE.Vector3) {
  if (pose === "sit") poseGroup.position.y = -0.42;
  if (pose === "lie") {
    // tip backward around the body-right axis → lying on the back, face up
    poseGroup.quaternion.setFromAxisAngle(right, Math.PI / 2);
    poseGroup.position.y = 0.16;
  }
}

// ── builders ─────────────────────────────────────────────────────────────────
function setAllMaterials(root: THREE.Object3D, mat: THREE.Material) {
  root.traverse((o) => { const m = o as THREE.Mesh; if (m.isMesh) m.material = mat; });
}

function buildCharacter(modelId: string, pose: string, board: boolean, selected: boolean): THREE.Group | null {
  const cached = glbCache.get(`char:${modelId}`);
  if (!cached) return null;
  const wrapper = new THREE.Group();

  const makeRig = () => {
    const clone = SkeletonUtils.clone(cached) as THREE.Group;
    clone.updateMatrixWorld(true);
    // normalize via the Hips bone height (~0.95m on a 1.75m person) — robust even
    // when a stray accessory mesh pollutes the bounding box
    const hips = clone.getObjectByName("Hips");
    let s = 1;
    if (hips) {
      const hp = new THREE.Vector3();
      hips.getWorldPosition(hp);
      if (hp.y > 0.01) s = 0.95 / hp.y;
    }
    if (!hips || s <= 0 || !isFinite(s)) {
      const box = new THREE.Box3().setFromObject(clone);
      const h = box.max.y - box.min.y;
      s = h > 0 ? 1.75 / h : 1;
    }
    clone.scale.setScalar(s);
    return clone;
  };

  // inner pose group: pose tilt/drop lives here; the outer wrapper stays
  // reserved for the entity's own transform (position, free rotation, scale)
  const poseGroup = new THREE.Group();
  wrapper.add(poseGroup);

  const main = makeRig();
  poseGroup.add(main);
  const right = poseBones(main, pose);

  if (board) {
    // white fill on the main rig…
    setAllMaterials(main, new THREE.MeshBasicMaterial({ color: selected ? 0xdbe7f8 : 0xffffff }));
    // …and a full second rig as the black inflated-outline shell (skinned meshes
    // can't share a hull child, so the whole skeleton is duplicated and posed identically)
    const shell = makeRig();
    poseGroup.add(shell);
    poseBones(shell, pose);
    // per-mesh scale-aware outline (these rigs are authored ×100 — a fixed inflate explodes)
    wrapper.updateMatrixWorld(true);
    const outColor = selected ? 0x2a5aa0 : 0x1a1a1a;
    shell.traverse((o) => {
      const m = o as THREE.Mesh;
      if (m.isMesh) m.material = outlineMaterial(outColor, 0.012 / worldScaleOf(m));
    });
  }

  // pose-level drop/tilt exactly once, after all rigs are posed
  poseWrapper(poseGroup, pose, right);
  return wrapper;
}

function buildPropModel(propId: string): THREE.Group | null {
  const cached = glbCache.get(`prop:${propId}`);
  if (!cached) return null;
  const clone = cached.clone(true);
  const wrapper = new THREE.Group();
  wrapper.add(clone);
  // normalize the model's LARGEST dimension to a real-world size, then sit on the ground
  let box = new THREE.Box3().setFromObject(clone);
  const dim = Math.max(box.max.x - box.min.x, box.max.y - box.min.y, box.max.z - box.min.z);
  const target = PROP_S[propId] ?? 1;
  if (dim > 1e-4) clone.scale.setScalar(target / dim);
  clone.updateMatrixWorld(true);
  box = new THREE.Box3().setFromObject(clone);
  clone.position.y = -box.min.y;
  return wrapper;
}

// fallback capsule figure (used if a model fails to load)
function makeCapsuleFigure(pose: string, color: string): THREE.Group {
  const g = new THREE.Group();
  const mat = new THREE.MeshStandardMaterial({ color, roughness: 0.8 });
  const mk = (geo: THREE.BufferGeometry, y: number, offY = 0) => {
    const pivot = new THREE.Group();
    const mesh = new THREE.Mesh(geo, mat);
    mesh.position.y = offY; pivot.add(mesh); pivot.position.y = y; g.add(pivot);
    return pivot;
  };
  const legGeo = new THREE.CapsuleGeometry(0.07, 0.66, 4, 8);
  const legL = mk(legGeo, 0.85, -0.4); legL.position.x = -0.11;
  const legR = mk(legGeo, 0.85, -0.4); legR.position.x = 0.11;
  mk(new THREE.CapsuleGeometry(0.16, 0.42, 4, 8), 0.85, 0.32);
  mk(new THREE.SphereGeometry(0.12, 12, 12), 1.52, 0);
  const armGeo = new THREE.CapsuleGeometry(0.05, 0.52, 4, 8);
  const armL = mk(armGeo, 1.32, -0.31); armL.position.x = -0.24;
  const armR = mk(armGeo, 1.32, -0.31); armR.position.x = 0.24;
  if (pose === "sit") { legL.rotation.x = -1.5; legR.rotation.x = -1.5; g.position.y = -0.42; }
  return g;
}

function makePrimitive(type: string, color: string): THREE.Group {
  const g = new THREE.Group();
  const mat = new THREE.MeshStandardMaterial({ color, roughness: 0.85 });
  const add = (geo: THREE.BufferGeometry, x: number, y: number, z: number) => {
    const m = new THREE.Mesh(geo, mat); m.position.set(x, y, z); g.add(m); return m;
  };
  switch (type) {
    case "wall": add(new THREE.BoxGeometry(3, 2.6, 0.12), 0, 1.3, 0); break;
    default: add(new THREE.BoxGeometry(0.8, 0.8, 0.8), 0, 0.4, 0);
  }
  return g;
}

function makeLabel(text: string, board: boolean): THREE.Sprite {
  const c = document.createElement("canvas");
  c.width = 256; c.height = 64;
  const ctx = c.getContext("2d")!;
  ctx.fillStyle = board ? "rgba(255,255,255,0.85)" : "rgba(10,14,23,0.75)"; ctx.fillRect(0, 0, 256, 64);
  if (board) { ctx.strokeStyle = "#1a1a1a"; ctx.lineWidth = 3; ctx.strokeRect(2, 2, 252, 60); }
  ctx.fillStyle = board ? "#1a1a1a" : "#e6ebf5"; ctx.font = "bold 30px Arial"; ctx.textAlign = "center"; ctx.textBaseline = "middle";
  ctx.fillText(text.toUpperCase().slice(0, 14), 128, 34);
  const sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: new THREE.CanvasTexture(c), depthTest: false }));
  sp.scale.set(0.9, 0.22, 1);
  sp.position.y = 1.95;
  return sp;
}

// Storyboard look: flat white fill + normal-inflated black outline (works on skinned meshes too).
// `inflate` is in the mesh's LOCAL units — callers divide the desired world thickness
// by the mesh's world scale (some models are authored ×100, so a fixed constant explodes).
function outlineMaterial(color: number, inflate: number) {
  const m = new THREE.MeshStandardMaterial({ color, roughness: 1, metalness: 0, side: THREE.BackSide });
  m.onBeforeCompile = (sh) => {
    sh.vertexShader = sh.vertexShader.replace("#include <begin_vertex>", `#include <begin_vertex>\ntransformed += objectNormal * ${inflate.toFixed(6)};`);
  };
  // three caches programs by material type + onBeforeCompile string; make each inflate unique
  m.customProgramCacheKey = () => `outline-${inflate.toFixed(6)}`;
  return m;
}
function worldScaleOf(o: THREE.Object3D): number {
  const v = new THREE.Vector3();
  o.getWorldScale(v);
  return Math.max(Math.abs(v.x), 1e-6);
}
// (static meshes only — skinned characters get a full duplicated shell rig in buildCharacter)
function applyBoardLook(root: THREE.Object3D, selected: boolean) {
  root.updateMatrixWorld(true);
  const fill = new THREE.MeshBasicMaterial({ color: selected ? 0xdbe7f8 : 0xffffff });
  const outMat = (m: THREE.Object3D) => outlineMaterial(selected ? 0x2a5aa0 : 0x1a1a1a, 0.012 / worldScaleOf(m));
  const meshes: THREE.Mesh[] = [];
  root.traverse((o) => {
    const m = o as THREE.Mesh;
    if (m.isMesh && !(m as THREE.SkinnedMesh).isSkinnedMesh && !o.userData.isOutline && !(o as any).isSprite) meshes.push(m);
  });
  for (const m of meshes) {
    m.material = fill;
    const out = new THREE.Mesh(m.geometry, outMat(m));
    out.userData.isOutline = true;
    m.add(out);
  }
}

// color look selection glow
function applyColorSelection(root: THREE.Object3D) {
  root.traverse((o) => {
    const m = o as THREE.Mesh;
    if (m.isMesh && (m.material as any)) {
      const mats = Array.isArray(m.material) ? m.material : [m.material];
      mats.forEach((mat: any) => { if (mat.emissive) { mat = mat.clone(); } });
      // clone materials so the cache isn't tinted
      m.material = Array.isArray(m.material)
        ? (m.material as any[]).map((mat: any) => { const c = mat.clone(); if (c.emissive) c.emissive = new THREE.Color("#2a5aa0"); return c; })
        : (() => { const c = (m.material as any).clone(); if (c.emissive) c.emissive = new THREE.Color("#2a5aa0"); return c; })();
    }
  });
}

// ─────────────────────────────────────────────────────────────────────────────
export default function StageEditor({ initial, ar, onSave, onSaveNext, onClose }: {
  initial: Scene3D | null;
  ar: boolean;
  onSave: (image: string, scene3d: Scene3D, lens: string) => void;
  /** save this frame, then continue in the stage on a NEW frame that starts from this setup */
  onSaveNext?: (image: string, scene3d: Scene3D, lens: string) => void;
  onClose: () => void;
}) {
  const mountRef = useRef<HTMLDivElement>(null);
  const [entities, setEntities] = useState<StageEntity[]>(initial?.entities ?? []);
  const [cam, setCam] = useState<StageCamera>(initial?.camera ?? DEFAULT_CAM);
  const [selId, setSelId] = useState<string | null>(null);
  const [gizmoMode, setGizmoMode] = useState<"translate" | "rotate" | "scale">("translate");
  const [look, setLook] = useState<"board" | "color">(initial?.look ?? "board");
  const [ready, setReady] = useState(false);
  const [helpOpen, setHelpOpen] = useState(false);

  const three = useRef<{
    renderer: THREE.WebGLRenderer; scene: THREE.Scene; camera: THREE.PerspectiveCamera;
    objects: Map<string, THREE.Group>; raycaster: THREE.Raycaster; ground: THREE.Mesh;
    gridDark: THREE.GridHelper; gridBoard: THREE.GridHelper; tc: TransformControls;
  } | null>(null);
  const stateRef = useRef({ entities, cam, selId, look });
  stateRef.current = { entities, cam, selId, look };
  // latest action closures for the mount-once keyboard handler (avoids stale selId).
  // delSel/duplicateSel/undo/redo are hoisted function declarations, so referencing
  // them here (before their textual definition) is fine and grabs THIS render's closures.
  const actionsRef = useRef({ delSel: () => {}, duplicateSel: () => {}, undo: () => {}, redo: () => {} });
  actionsRef.current = { delSel, duplicateSel, undo, redo };
  const navRef = useRef<{ mode: "orbit" | "pan" | "dolly"; x: number; y: number; pid: number } | null>(null);
  const draggingRef = useRef(false);

  // ── undo / redo (entity history) ──
  const histRef = useRef<{ past: StageEntity[][]; future: StageEntity[][] }>({ past: [], future: [] });
  const [, forceHist] = useState(0);
  function beginChange() {
    histRef.current.past.push(stateRef.current.entities);
    if (histRef.current.past.length > 60) histRef.current.past.shift();
    histRef.current.future = [];
    forceHist((v) => v + 1);
  }
  function undo() {
    const h = histRef.current;
    if (!h.past.length) return;
    h.future.push(stateRef.current.entities);
    setEntities(h.past.pop()!);
    setSelId(null);
    forceHist((v) => v + 1);
  }
  function redo() {
    const h = histRef.current;
    if (!h.future.length) return;
    h.past.push(stateRef.current.entities);
    setEntities(h.future.pop()!);
    setSelId(null);
    forceHist((v) => v + 1);
  }
  const canUndo = histRef.current.past.length > 0;
  const canRedo = histRef.current.future.length > 0;

  const sel = entities.find((e) => e.id === selId) ?? null;

  // preload models
  useEffect(() => { loadAllModels().then(() => setReady(true)); }, []);

  // ── init three ──
  useEffect(() => {
    const mount = mountRef.current!;
    const renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    mount.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    scene.background = new THREE.Color("#10151f");
    scene.fog = new THREE.Fog("#10151f", 250, 1400);

    const camera = new THREE.PerspectiveCamera(50, 16 / 9, 0.05, 4000);

    scene.add(new THREE.AmbientLight(0xbcc8e0, 0.7));
    const key = new THREE.DirectionalLight(0xffffff, 1.4); key.position.set(5, 10, 4); scene.add(key);
    const rim = new THREE.DirectionalLight(0x88aaff, 0.4); rim.position.set(-6, 6, -6); scene.add(rim);

    const ground = new THREE.Mesh(new THREE.PlaneGeometry(4000, 4000), new THREE.MeshStandardMaterial({ color: "#c2c6cc", roughness: 1 }));
    ground.rotation.x = -Math.PI / 2; scene.add(ground);
    const gridDark = new THREE.GridHelper(400, 400, 0x2e3a5a, 0x223049); (gridDark.material as THREE.Material).transparent = true; (gridDark.material as any).opacity = 0.5; scene.add(gridDark);
    const gridBoard = new THREE.GridHelper(400, 400, 0x555555, 0xbbbbbb); (gridBoard.material as THREE.Material).transparent = true; (gridBoard.material as any).opacity = 0.55; gridBoard.visible = false; scene.add(gridBoard);

    const raycaster = new THREE.Raycaster();

    // Maya-style gizmo (TransformControls): stable dragging, no jumping
    const tc = new TransformControls(camera, renderer.domElement);
    tc.setMode("translate");
    tc.setSize(0.85);
    const tcHelper: THREE.Object3D = (tc as any).getHelper ? (tc as any).getHelper() : (tc as unknown as THREE.Object3D);
    scene.add(tcHelper);
    // Commit the gizmo result to React state ONLY at drag-end (no per-frame
    // setState → no feedback loop → no jumpy scaling). During the drag the object
    // is manipulated directly by TransformControls and the sync effect leaves it be.
    const commitFromGizmo = () => {
      const obj = tc.object as THREE.Object3D | undefined;
      const id = obj?.userData?.entityId;
      if (!obj || !id) return;
      const norm = (rad: number) => ((Math.round(THREE.MathUtils.radToDeg(rad)) % 360) + 360) % 360;
      const ax = (v: number) => +Math.max(v, 0.05).toFixed(3);
      setEntities((es) => es.map((en) => en.id === id
        ? {
            ...en,
            x: +obj.position.x.toFixed(2), z: +obj.position.z.toFixed(2),
            y: +Math.max(obj.position.y, -0.5).toFixed(2),
            rotY: norm(obj.rotation.y), rotX: norm(obj.rotation.x), rotZ: norm(obj.rotation.z),
            // per-axis scale straight from the gizmo (single-axis stretching works);
            // `scale` keeps the average so the uniform slider stays meaningful
            sx: ax(obj.scale.x), sy: ax(obj.scale.y), sz: ax(obj.scale.z),
            scale: ax((obj.scale.x + obj.scale.y + obj.scale.z) / 3),
          }
        : en));
    };
    tc.addEventListener("dragging-changed", (e: any) => {
      draggingRef.current = e.value;
      if (e.value) beginChange();      // snapshot for undo before the gesture
      else commitFromGizmo();          // write final transform once, on release
    });

    three.current = { renderer, scene, camera, objects: new Map(), raycaster, ground, gridDark, gridBoard, tc };

    function resize() {
      const w = mount.clientWidth, h = mount.clientHeight;
      let vw = w, vh = (w * 9) / 16;
      if (vh > h) { vh = h; vw = (h * 16) / 9; }
      renderer.setSize(vw, vh);
      renderer.domElement.style.margin = "auto";
    }
    resize();
    const ro = new ResizeObserver(resize); ro.observe(mount);

    let raf = 0;
    const loop = () => {
      const { cam } = stateRef.current;
      const a = (cam.angle * Math.PI) / 180;
      camera.position.set(cam.tx + Math.sin(a) * cam.dist, cam.height, cam.tz + Math.cos(a) * cam.dist);
      camera.lookAt(cam.tx, cam.ty ?? 1.1, cam.tz);
      camera.setFocalLength(cam.focal);
      renderer.render(scene, camera);
      raf = requestAnimationFrame(loop);
    };
    loop();

    // pointer: Maya nav (Alt+LMB tumble · MMB pan · Alt+RMB / wheel dolly) + click-select
    const clamp = (v: number, a: number, b: number) => Math.max(a, Math.min(b, v));
    function ndc(e: PointerEvent) {
      const r = renderer.domElement.getBoundingClientRect();
      return new THREE.Vector2(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
    }
    function onDown(e: PointerEvent) {
      if (e.altKey || e.button === 1) {
        const mode = e.button === 2 ? "dolly" : (e.button === 1 ? "pan" : "orbit");
        navRef.current = { mode, x: e.clientX, y: e.clientY, pid: e.pointerId };
        tc.enabled = false;
        e.preventDefault();
        return;
      }
      if (e.button !== 0) return;
      if ((tc as any).axis || (tc as any).dragging) return;
      raycaster.setFromCamera(ndc(e), camera);
      const t = three.current!;
      const hits = raycaster.intersectObjects(Array.from(t.objects.values()), true);
      if (hits.length) {
        let obj: THREE.Object3D | null = hits[0].object;
        while (obj && !obj.userData.entityId) obj = obj.parent;
        if (obj?.userData.entityId) setSelId(obj.userData.entityId);
      } else { setSelId(null); }
    }
    function onMove(e: PointerEvent) {
      const nav = navRef.current;
      if (!nav) return;
      const dx = e.clientX - nav.x, dy = e.clientY - nav.y;
      nav.x = e.clientX; nav.y = e.clientY;
      if (nav.mode === "orbit") {
        setCam((c) => ({ ...c, angle: (c.angle - dx * 0.4 + 360) % 360, height: clamp(c.height + dy * 0.05, -8, 120) }));
      } else if (nav.mode === "pan") {
        // true camera track: horizontal = screen-right on the ground,
        // vertical = pedestal (camera + look-target move up/down together)
        setCam((c) => {
          const a = (c.angle * Math.PI) / 180;
          const rX = Math.cos(a), rZ = -Math.sin(a);
          const k = 0.0011 * c.dist;            // gentler track
          const vy = dy * k * 0.8;              // vertical pedestal a touch slower still
          return {
            ...c,
            tx: c.tx - dx * rX * k,
            tz: c.tz - dx * rZ * k,
            height: clamp(c.height + vy, -5, 40),
            ty: (c.ty ?? 1.1) + vy,
          };
        });
      } else {
        setCam((c) => ({ ...c, dist: clamp(c.dist * (1 + dy * 0.006), 0.3, 500) }));
      }
    }
    function onUp() { navRef.current = null; tc.enabled = true; }
    function onWheel(e: WheelEvent) {
      e.preventDefault();
      setCam((c) => ({ ...c, dist: clamp(c.dist * (1 + e.deltaY * 0.0012), 0.3, 500) }));
    }
    function onCtx(e: MouseEvent) { e.preventDefault(); }
    renderer.domElement.addEventListener("pointerdown", onDown);
    window.addEventListener("pointermove", onMove);
    renderer.domElement.addEventListener("wheel", onWheel, { passive: false });
    renderer.domElement.addEventListener("contextmenu", onCtx);
    window.addEventListener("pointerup", onUp);

    return () => {
      cancelAnimationFrame(raf); ro.disconnect();
      renderer.domElement.removeEventListener("pointerdown", onDown);
      window.removeEventListener("pointermove", onMove);
      renderer.domElement.removeEventListener("wheel", onWheel);
      renderer.domElement.removeEventListener("contextmenu", onCtx);
      window.removeEventListener("pointerup", onUp);
      tc.detach(); tc.dispose(); scene.remove(tcHelper);
      renderer.dispose(); mount.removeChild(renderer.domElement);
      three.current = null;
    };
    // eslint-disable-next-line
  }, []);

  // ── sync entities → three objects ──
  useEffect(() => {
    const t = three.current; if (!t) return;
    const seen = new Set<string>();
    for (const en of entities) {
      seen.add(en.id);
      const sig = `${en.kind}|${en.model}|${en.prop}|${en.pose}|${en.color}|${en.name}|${en.id === selId}|${look}|${ready}`;
      let obj = t.objects.get(en.id);
      if (obj && obj.userData.sig !== sig) { t.scene.remove(obj); t.objects.delete(en.id); obj = undefined; }
      if (!obj) {
        const isSel = en.id === selId;
        if (en.kind === "figure") {
          const char = ready ? buildCharacter(en.model ?? "man-casual", en.pose ?? "stand", look === "board", isSel) : null;
          if (char) {
            obj = char; // board styling already applied inside buildCharacter
            if (look !== "board" && isSel) applyColorSelection(obj);
          } else {
            obj = makeCapsuleFigure(en.pose ?? "stand", en.color ?? "#6b93c9");
            if (look === "board") applyBoardLook(obj, isSel);
            else if (isSel) applyColorSelection(obj);
          }
          if (en.name) obj.add(makeLabel(en.name, look === "board"));
        } else {
          obj = (ready && PROP_MODELS.some((p) => p.id === en.prop) ? buildPropModel(en.prop!) : null)
             ?? makePrimitive(en.prop ?? "cube", en.color ?? "#61708e");
          if (look === "board") applyBoardLook(obj, isSel);
          else if (isSel) applyColorSelection(obj);
        }
        obj.userData.entityId = en.id; obj.userData.sig = sig;
        obj.traverse((o) => { o.userData.entityId = en.id; });
        t.scene.add(obj); t.objects.set(en.id, obj);
      }
      // don't stomp the object TransformControls is actively dragging
      if (!(draggingRef.current && en.id === selId)) {
        obj.position.x = en.x; obj.position.z = en.z;
        obj.position.y = en.y ?? 0;
        obj.rotation.set(((en.rotX ?? 0) * Math.PI) / 180, (en.rotY * Math.PI) / 180, ((en.rotZ ?? 0) * Math.PI) / 180);
        obj.scale.set(en.sx ?? en.scale, en.sy ?? en.scale, en.sz ?? en.scale);
      }
    }
    for (const [id, obj] of Array.from(t.objects.entries())) if (!seen.has(id)) { t.scene.remove(obj); t.objects.delete(id); }

    const selObj = selId ? t.objects.get(selId) : undefined;
    if (selObj) { if (t.tc.object !== selObj) t.tc.attach(selObj); }
    else t.tc.detach();
  }, [entities, selId, look, ready]);

  // gizmo mode
  useEffect(() => {
    const t = three.current; if (!t) return;
    t.tc.setMode(gizmoMode);
    // fully free: translate gets X/Y/Z arrows (Y = lift for jumps), rotate gets all
    // three rings (flips!), scale gets all handles
    t.tc.showX = true; t.tc.showY = true; t.tc.showZ = true;
  }, [gizmoMode]);

  // keyboard shortcuts (see the Help ? panel for the full list)
  useEffect(() => {
    function onKey(e: KeyboardEvent) {
      const tag = (e.target as HTMLElement)?.tagName;
      if (tag === "INPUT" || tag === "TEXTAREA" || (e.target as HTMLElement)?.isContentEditable) return;
      const k = e.key.toLowerCase();
      const mod = e.ctrlKey || e.metaKey;
      const A = actionsRef.current;
      if (mod && k === "z") { e.shiftKey ? A.redo() : A.undo(); }
      else if (mod && (k === "y")) A.redo();
      else if (mod && k === "d") A.duplicateSel();
      else if (!mod && k === "w") setGizmoMode("translate");
      else if (!mod && k === "e") setGizmoMode("rotate");
      else if (!mod && k === "r") setGizmoMode("scale");
      else if (!mod && k === "d") A.duplicateSel();
      else if (k === "f") {
        const s = stateRef.current;
        const en = s.entities.find((x) => x.id === s.selId);
        setCam((c) => ({ ...c, tx: en ? en.x : 0, tz: en ? en.z : 0, dist: 3.2 }));
      } else if (k === "delete" || k === "backspace") A.delSel();
      else if (k === "escape") setSelId(null);
      else if (k === "?" || (k === "/" && e.shiftKey)) setHelpOpen((v) => !v);
      else return;
      e.preventDefault();
    }
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
    // eslint-disable-next-line
  }, []);

  // look: storyboard (white paper, grey grid) vs color (navy stage)
  useEffect(() => {
    const t = three.current; if (!t) return;
    const board = look === "board";
    t.scene.background = new THREE.Color(board ? "#ffffff" : "#9297a0");
    t.scene.fog = new THREE.Fog(board ? "#ffffff" : "#9297a0", 250, 1400);
    // board ground must be UNLIT white (a lit material gets tinted by the blue lights)
    t.ground.material = board
      ? new THREE.MeshBasicMaterial({ color: "#ffffff" })
      : new THREE.MeshStandardMaterial({ color: "#c2c6cc", roughness: 1 });
    t.gridDark.visible = !board;
    t.gridBoard.visible = board;
  }, [look]);

  // ── actions ──
  function addFigure() {
    beginChange();
    const en: StageEntity = { id: uid(), kind: "figure", model: "man-casual", pose: "stand", color: FIG_COLORS[entities.filter(e => e.kind === "figure").length % FIG_COLORS.length], x: 0, z: 0, rotY: 180, scale: 1 };
    setEntities((es) => [...es, en]); setSelId(en.id);
  }
  function addProp(p: string) {
    beginChange();
    const en: StageEntity = { id: uid(), kind: "prop", prop: p, color: "#61708e", x: 1.5, z: 1.5, rotY: 0, scale: 1 };
    setEntities((es) => [...es, en]); setSelId(en.id);
  }
  // record=false lets continuous controls (sliders) snapshot once on gesture start
  function patchSel(fields: Partial<StageEntity>, record = true) {
    if (!selId) return;
    if (record) beginChange();
    setEntities((es) => es.map((e) => e.id === selId ? { ...e, ...fields } : e));
  }
  function delSel() { if (!selId) return; beginChange(); setEntities((es) => es.filter((e) => e.id !== selId)); setSelId(null); }
  function duplicateSel() {
    const cur = stateRef.current.entities.find((e) => e.id === selId);
    if (!cur) return;
    beginChange();
    const copy: StageEntity = { ...cur, id: uid(), x: cur.x + 0.6, z: cur.z + 0.6 };
    setEntities((es) => [...es, copy]); setSelId(copy.id);
  }

  function snapshot(next = false) {
    const t = three.current; if (!t) return;
    setSelId(null);
    setTimeout(() => {
      const tt = three.current; if (!tt) return;
      tt.renderer.setSize(1280, 720, false);
      const c = stateRef.current.cam;
      const a = (c.angle * Math.PI) / 180;
      tt.camera.aspect = 16 / 9; tt.camera.updateProjectionMatrix();
      tt.camera.position.set(c.tx + Math.sin(a) * c.dist, c.height, c.tz + Math.cos(a) * c.dist);
      tt.camera.lookAt(c.tx, c.ty ?? 1.1, c.tz);
      tt.renderer.render(tt.scene, tt.camera);
      const img = tt.renderer.domElement.toDataURL("image/jpeg", 0.88);
      const payload: Scene3D = { entities: stateRef.current.entities, camera: stateRef.current.cam, look: stateRef.current.look };
      if (next && onSaveNext) onSaveNext(img, payload, `${c.focal}mm`);
      else onSave(img, payload, `${c.focal}mm`);
    }, 60);
  }

  // ── UI ──
  const S = {
    panel: { background: "var(--c-0e131f)", borderInlineStart: "1px solid var(--c-182032)" } as React.CSSProperties,
    h: { fontSize: 9, letterSpacing: ".12em", textTransform: "uppercase", color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", margin: "14px 0 6px" } as React.CSSProperties,
    chip: (on: boolean): React.CSSProperties => ({ padding: "4px 9px", fontSize: 10.5, fontFamily: "DM Mono, monospace", borderRadius: 5, cursor: "pointer", border: `1px solid ${on ? "var(--c-6b93c9)" : "var(--c-233149)"}`, background: on ? "color-mix(in srgb, var(--c-6b93c9) 18%, transparent)" : "transparent", color: on ? "var(--c-6b93c9)" : "var(--c-7e8aa6)" }),
    slider: { width: "100%", accentColor: "var(--c-6b93c9)" } as React.CSSProperties,
    lbl: { fontSize: 10, color: "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", display: "flex", justifyContent: "space-between" } as React.CSSProperties,
  };
  const L = (en: string, arr: string) => (ar ? arr : en);

  return (
    <div style={{ position: "fixed", inset: 0, zIndex: 300, background: "var(--c-0a0e17)", display: "flex", flexDirection: "column", padding: 5, boxSizing: "border-box" }} dir={ar ? "rtl" : "ltr"}>
      {/* top bar */}
      <div style={{ height: 46, display: "flex", alignItems: "center", gap: 10, padding: "0 14px", background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", flexShrink: 0 }}>
        <div style={{ fontFamily: ar ? "Tajawal, sans-serif" : "Anton, sans-serif", fontSize: 15, letterSpacing: ".05em", color: "var(--c-e6ebf5)", flex: 1 }}>
          {L("3D STAGE", "المسرح ثلاثي الأبعاد")}
        </div>
        {/* undo / redo */}
        <div style={{ display: "flex", gap: 4 }}>
          <button onClick={undo} disabled={!canUndo} title={L("Undo (Ctrl+Z)", "تراجع")}
            style={{ ...S.chip(false), opacity: canUndo ? 1 : 0.35, display: "flex", alignItems: "center", padding: "5px 8px" }}><Undo2 size={13} /></button>
          <button onClick={redo} disabled={!canRedo} title={L("Redo (Ctrl+Y)", "إعادة")}
            style={{ ...S.chip(false), opacity: canRedo ? 1 : 0.35, display: "flex", alignItems: "center", padding: "5px 8px" }}><Redo2 size={13} /></button>
        </div>
        <button onClick={() => setHelpOpen(true)} title={L("Help (?)", "مساعدة")}
          style={{ ...S.chip(false), display: "flex", alignItems: "center", padding: "5px 8px" }}><HelpCircle size={14} /></button>
        <div style={{ display: "flex", gap: 4 }}>
          <button onClick={() => setLook("board")} style={S.chip(look === "board")}>{L("Board", "لوحة")}</button>
          <button onClick={() => setLook("color")} style={S.chip(look === "color")}>{L("Color", "ألوان")}</button>
        </div>
        <button onClick={() => snapshot(true)} title={L("Save this frame and start the next shot from this setup", "احفظ هذا الإطار وابدأ اللقطة التالية من نفس الإعداد")}
          style={{ display: "flex", alignItems: "center", gap: 6, background: "transparent", border: "1px solid var(--c-6b93c9)", borderRadius: 6, padding: "6px 12px", color: "var(--c-6b93c9)", cursor: "pointer", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 700 }}>
          <Copy size={13} /> {L("Snapshot + Next", "لقطة + التالي")}
        </button>
        <button onClick={() => snapshot(false)} style={{ display: "flex", alignItems: "center", gap: 6, background: "var(--c-6b93c9)", border: "none", borderRadius: 6, padding: "6px 14px", color: "var(--c-0a0e17)", cursor: "pointer", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 700 }}>
          <CamIcon size={13} /> {L("Snapshot", "لقطة")}
        </button>
        <button onClick={onClose} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "6px 9px", color: "var(--c-7e8aa6)", cursor: "pointer" }}><X size={14} /></button>
      </div>

      <div style={{ flex: 1, display: "flex", minHeight: 0 }}>
        {/* viewport */}
        <div ref={mountRef} style={{ flex: 1, display: "flex", alignItems: "center", justifyContent: "center", overflow: "hidden", background: "#05070d", position: "relative" }}>
          {!ready && (
            <div style={{ position: "absolute", inset: 0, display: "flex", alignItems: "center", justifyContent: "center", zIndex: 5, color: "var(--c-586b8a)", fontSize: 12, fontFamily: "DM Mono, monospace", background: "rgba(5,7,13,.6)" }}>
              {L("Loading models…", "جاري تحميل النماذج…")}
            </div>
          )}
        </div>

        {/* panel */}
        <div style={{ width: 270, minWidth: 270, overflowY: "auto", padding: "4px 16px 20px", ...S.panel }}>
          <div style={S.h}>{L("Add", "إضافة")}</div>
          <div style={{ display: "flex", flexWrap: "wrap", gap: 6 }}>
            <button onClick={addFigure} style={{ ...S.chip(false), display: "flex", alignItems: "center", gap: 5 }}><User size={12} /> {L("Character", "شخصية")}</button>
            {PROP_MODELS.map((p) => <button key={p.id} onClick={() => addProp(p.id)} style={S.chip(false)}>{p.label}</button>)}
            {PRIMITIVES.map((p) => <button key={p.id} onClick={() => addProp(p.id)} style={S.chip(false)}>{p.label}</button>)}
          </div>

          {sel && (
            <>
              <div style={S.h}>{sel.kind === "figure" ? L("Character", "الشخصية") : L("Prop", "العنصر")}</div>
              <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 8 }}>
                <button onClick={() => setGizmoMode("translate")} style={{ ...S.chip(gizmoMode === "translate"), display: "flex", alignItems: "center", gap: 4 }}><Move size={11} /> {L("Move", "تحريك")}</button>
                <button onClick={() => setGizmoMode("rotate")} style={{ ...S.chip(gizmoMode === "rotate"), display: "flex", alignItems: "center", gap: 4 }}><RotateCw size={11} /> {L("Rotate", "تدوير")}</button>
                <button onClick={() => setGizmoMode("scale")} style={S.chip(gizmoMode === "scale")}>{L("Scale", "حجم")}</button>
                <button onClick={() => patchSel({ x: 0, z: 0, y: 0, rotX: 0, rotZ: 0, rotY: sel.kind === "figure" ? 180 : 0, scale: 1, sx: undefined, sy: undefined, sz: undefined })} title={L("Reset transform", "إعادة الضبط")}
                  style={{ ...S.chip(false), display: "flex", alignItems: "center", gap: 4 }}><RefreshCcw size={11} /> {L("Reset", "إعادة")}</button>
              </div>
              {sel.kind === "figure" && (
                <>
                  <input value={sel.name ?? ""} onChange={(e) => patchSel({ name: e.target.value })} placeholder={L("Name (cast)", "الاسم")}
                    style={{ width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "6px 9px", fontSize: 12, color: "var(--c-e6ebf5)", outline: "none", marginBottom: 8 }} />
                  <div style={{ ...S.h, margin: "6px 0 4px" }}>{L("Model", "النموذج")}</div>
                  <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 8 }}>
                    {CHARACTERS.map((c) => <button key={c.id} onClick={() => patchSel({ model: c.id })} style={S.chip((sel.model ?? "man-casual") === c.id)}>{c.label}</button>)}
                  </div>
                  <div style={{ ...S.h, margin: "6px 0 4px" }}>{L("Pose", "الوضعية")}</div>
                  <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 8 }}>
                    {POSES.map((p) => <button key={p} onClick={() => patchSel({ pose: p })} style={S.chip(sel.pose === p)}>{p}</button>)}
                  </div>
                </>
              )}
              {sel.kind === "prop" && PRIMITIVES.some((p) => p.id === sel.prop) && (
                <div style={{ display: "flex", gap: 6, marginBottom: 8 }}>
                  {FIG_COLORS.map((c) => (
                    <div key={c} onClick={() => patchSel({ color: c })} style={{ width: 16, height: 16, borderRadius: "50%", background: c, cursor: "pointer", border: `2px solid ${sel.color === c ? "var(--c-e6ebf5)" : "transparent"}` }} />
                  ))}
                </div>
              )}
              <div style={S.lbl}><span>{L("Rotation", "الدوران")}</span><span>{sel.rotY}°</span></div>
              <input type="range" min={0} max={360} value={sel.rotY} onPointerDown={beginChange} onChange={(e) => patchSel({ rotY: +e.target.value }, false)} style={S.slider} />
              <div style={S.lbl}><span>{L("Scale", "الحجم")}</span><span>{sel.scale.toFixed(2)}</span></div>
              <input type="range" min={0.3} max={3} step={0.01} value={sel.scale} onPointerDown={beginChange} onChange={(e) => patchSel({ scale: +e.target.value, sx: undefined, sy: undefined, sz: undefined }, false)} style={S.slider} />
              <button onClick={delSel} style={{ ...S.chip(false), display: "flex", alignItems: "center", gap: 5, marginTop: 8, color: "var(--c-e86a6a)", borderColor: "color-mix(in srgb, var(--c-e86a6a) 40%, transparent)" }}>
                <Trash2 size={11} /> {L("Delete", "حذف")}
              </button>
            </>
          )}

          <div style={{ ...S.h, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
            <span>{L("Camera", "الكاميرا")}</span>
            <button onClick={() => setCam(DEFAULT_CAM)} title={L("Reset camera", "إعادة ضبط الكاميرا")}
              style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer", padding: 0, display: "flex" }}><RefreshCcw size={11} /></button>
          </div>
          <div style={{ display: "flex", flexWrap: "wrap", gap: 5, marginBottom: 8 }}>
            {FOCALS.map((f) => <button key={f} onClick={() => setCam((c) => ({ ...c, focal: f }))} style={S.chip(cam.focal === f)}>{f}mm</button>)}
            <input type="number" min={8} max={1200} value={cam.focal}
              onChange={(e) => { const v = parseInt(e.target.value); if (!isNaN(v)) setCam((c) => ({ ...c, focal: Math.max(8, Math.min(1200, v)) })); }}
              title={L("Custom focal length", "بعد بؤري مخصص")}
              style={{ width: 58, background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "3px 6px", fontSize: 10.5, color: "var(--c-e6ebf5)", fontFamily: "DM Mono, monospace", outline: "none" }} />
          </div>
          {/* Maya-style navigation only — no sliders. */}
          <div style={{ marginTop: 6, fontSize: 10, lineHeight: 1.7, color: "var(--c-586b8a)", fontFamily: ar ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
            {L("Alt + Left-drag → orbit", "Alt + سحب يسار ← دوران")}<br />
            {L("Middle-drag → pan / pedestal", "الزر الأوسط ← تحريك / رفع")}<br />
            {L("Wheel or Alt + Right-drag → dolly", "العجلة أو Alt + سحب يمين ← تقريب")}
          </div>
          <div style={{ marginTop: 12, fontSize: 10, lineHeight: 1.6, color: "var(--c-3d4c66)", fontFamily: ar ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
            {L("Press ? for help & shortcuts.", "اضغط ؟ للمساعدة والاختصارات.")}
          </div>
        </div>
      </div>

      {/* Help overlay */}
      {helpOpen && (
        <div onClick={() => setHelpOpen(false)}
          style={{ position: "absolute", inset: 0, zIndex: 10, background: "rgba(5,7,13,.72)", display: "flex", alignItems: "center", justifyContent: "center" }}>
          <div onClick={(e) => e.stopPropagation()}
            style={{ width: 560, maxWidth: "90%", maxHeight: "84%", overflowY: "auto", background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 10, padding: "22px 26px", boxShadow: "0 20px 70px rgba(0,0,0,.6)" }}>
            <div style={{ display: "flex", alignItems: "center", marginBottom: 14 }}>
              <div style={{ flex: 1, fontFamily: ar ? "Tajawal, sans-serif" : "Anton, sans-serif", fontSize: 18, color: "var(--c-e6ebf5)", letterSpacing: ".04em" }}>{L("Storyboard Stage ▸ Help", "المسرح ▸ مساعدة")}</div>
              <button onClick={() => setHelpOpen(false)} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "4px 8px", color: "var(--c-7e8aa6)", cursor: "pointer" }}><X size={14} /></button>
            </div>
            {HELP_SECTIONS(ar).map((sec) => (
              <div key={sec.title} style={{ marginBottom: 16 }}>
                <div style={{ fontSize: 10, letterSpacing: ".14em", textTransform: "uppercase", color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace", marginBottom: 7 }}>{sec.title}</div>
                {sec.rows.map((r, i) => (
                  <div key={i} style={{ display: "flex", gap: 12, padding: "3px 0", fontFamily: ar ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
                    <span style={{ minWidth: 150, fontFamily: "DM Mono, monospace", fontSize: 11.5, color: "var(--c-aab4cc)" }}>{r[0]}</span>
                    <span style={{ flex: 1, fontSize: 12.5, color: "var(--c-7e8aa6)" }}>{r[1]}</span>
                  </div>
                ))}
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}

// ── help content ─────────────────────────────────────────────────────────────
function HELP_SECTIONS(ar: boolean): { title: string; rows: [string, string][] }[] {
  const L = (en: string, arr: string) => (ar ? arr : en);
  return [
    {
      title: L("Camera", "الكاميرا"),
      rows: [
        ["Alt + Left-drag", L("Orbit / tumble", "دوران حول الهدف")],
        ["Middle-drag", L("Pan (track)", "تحريك أفقي")],
        ["Alt + Right-drag / Wheel", L("Dolly (zoom in-out)", "تقريب وإبعاد")],
        ["F", L("Frame the selected object", "تأطير العنصر المحدد")],
        [L("18–500mm + custom", "18–500مم + مخصص"), L("Lens focal length", "البعد البؤري للعدسة")],
      ],
    },
    {
      title: L("Objects & Gizmo", "العناصر وأداة التحكم"),
      rows: [
        [L("Left-click", "نقرة يسار"), L("Select a character / prop", "تحديد شخصية أو عنصر")],
        ["W", L("Move gizmo (X/Y/Z arrows)", "أداة التحريك")],
        ["E", L("Rotate gizmo (free, flips!)", "أداة التدوير الحرة")],
        ["R", L("Scale gizmo", "أداة تغيير الحجم")],
        ["Ctrl/Cmd + D  ·  D", L("Duplicate selected", "تكرار المحدد")],
        ["Delete / Backspace", L("Remove selected", "حذف المحدد")],
        ["Esc", L("Deselect", "إلغاء التحديد")],
      ],
    },
    {
      title: L("History & Frame", "السجل والإطار"),
      rows: [
        ["Ctrl/Cmd + Z", L("Undo", "تراجع")],
        ["Ctrl/Cmd + Shift + Z  ·  Ctrl+Y", L("Redo", "إعادة")],
        ["Snapshot", L("Render this setup into the frame", "حفظ اللقطة في الإطار")],
        ["Snapshot + Next", L("Save, then start the next shot from this setup", "حفظ ثم بدء اللقطة التالية من نفس الإعداد")],
        [L("Board / Color", "لوحة / ألوان"), L("Storyboard line-art vs colour preview", "أسلوب الرسم أو الألوان")],
        ["?", L("Toggle this help", "إظهار/إخفاء المساعدة")],
      ],
    },
  ];
}
