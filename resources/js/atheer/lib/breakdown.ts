// Script breakdown element categories — Movie Magic style, SAE-scoped set.
export type Category = {
  key: string;
  label: string;
  labelAr: string;
  color: string; // hex
};

export const CATEGORIES: Category[] = [
  { key: "cast",     label: "Character",   labelAr: "شخصية",       color: "#e86a6a" },
  { key: "extras",   label: "Background",  labelAr: "كومبارس",     color: "#e8936a" },
  { key: "stunts",   label: "Stunts",      labelAr: "مخاطر",       color: "#e8c86a" },
  { key: "props",    label: "Props",       labelAr: "إكسسوار",     color: "#6aaa6a" },
  { key: "wardrobe", label: "Wardrobe",    labelAr: "أزياء",       color: "#6ae8b0" },
  { key: "makeup",   label: "Makeup/Hair", labelAr: "ماكياج",      color: "#6ac8e8" },
  { key: "vehicles", label: "Vehicles",    labelAr: "مركبات",      color: "#6b9ae8" },
  { key: "location", label: "Location",    labelAr: "موقع",        color: "#a06ae8" },
  { key: "sfx",      label: "SFX",         labelAr: "مؤثرات",      color: "#e86ab0" },
  { key: "vfx",      label: "VFX",         labelAr: "خدع بصرية",   color: "#c86ae8" },
  { key: "sound",    label: "Sound",       labelAr: "صوت",         color: "#6b93c9" },
  { key: "animals",  label: "Animals",     labelAr: "حيوانات",     color: "#b0a86a" },
  { key: "custom",   label: "Other",       labelAr: "أخرى",        color: "#7e8aa6" },
];

export const CAT_MAP: Record<string, Category> = Object.fromEntries(
  CATEGORIES.map((c) => [c.key, c])
);

export function catColor(key: string): string {
  return CAT_MAP[key]?.color ?? "#7e8aa6";
}

// hex (#rrggbb) → rgba string at given alpha
export function rgba(hex: string, alpha: number): string {
  const h = hex.replace("#", "");
  const r = parseInt(h.slice(0, 2), 16);
  const g = parseInt(h.slice(2, 4), 16);
  const b = parseInt(h.slice(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}
