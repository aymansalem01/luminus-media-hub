export type { Database } from "./database";

export type Role = "director" | "producer" | "ad" | "dp" | "crew";

export type ProjectStatus = "development" | "pre-production" | "production" | "post" | "completed";

export type Project = {
  id: string;
  title: string;
  logline: string | null;
  status: ProjectStatus;
  owner_id: string;
  created_at: string;
  updated_at: string;
  genre: string | null;
  cover_url: string | null;
  shoot_days: number | null;
};

export type CrewMember = {
  id: string;
  project_id: string;
  user_id: string | null;
  name: string;
  role: string;
  department: string;
  email: string | null;
  phone: string | null;
};

export type SceneStatus = "not_started" | "scheduled" | "filmed" | "cut";

export type Scene = {
  id: string;
  project_id: string;
  scene_number: string;
  heading: string;
  synopsis: string | null;
  location: string | null;
  int_ext: "INT" | "EXT" | "INT/EXT" | null;
  day_night: "DAY" | "NIGHT" | "DAWN" | "DUSK" | null;
  page_count: number | null;
  status: SceneStatus;
};

export type BudgetCategory = {
  id: string;
  project_id: string;
  name: string;
  department: string;
  estimated: number;
  actual: number;
};

export type Shot = {
  id: string;
  project_id: string;
  scene_id: string | null;
  shot_number: string;
  description: string | null;
  shot_type: string | null;
  lens: string | null;
  movement: string | null;
  status: "pending" | "approved" | "filmed";
};
