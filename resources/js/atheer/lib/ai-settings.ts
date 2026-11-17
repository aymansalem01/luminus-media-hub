// AI provider settings — stored in localStorage (per machine), never inside the
// .atheer project file, so an API key is never shared when a project is sent to
// someone else. The actual API call happens in the Electron main process
// (avoids browser CORS + keeps the key out of page network logs).

export type AIProvider = "openai" | "anthropic" | "custom" | "ollama";

export type AISettings = {
  provider: AIProvider;
  apiKey: string;
  model: string;
  baseUrl: string; // used by "custom" (any OpenAI-compatible endpoint)
};

export const PROVIDER_LABELS: Record<AIProvider, string> = {
  openai: "OpenAI",
  anthropic: "Anthropic (Claude)",
  custom: "Custom (OpenAI-compatible)",
  ollama: "Local (Ollama)",
};

export const DEFAULT_MODEL: Record<AIProvider, string> = {
  openai: "gpt-4o-mini",
  anthropic: "claude-3-5-haiku-latest",
  custom: "",
  ollama: "gemma3:4b",
};

const KEY = "atheer:ai";

export function loadAISettings(): AISettings {
  const fallback: AISettings = { provider: "openai", apiKey: "", model: DEFAULT_MODEL.openai, baseUrl: "" };
  if (typeof window === "undefined") return fallback;
  try {
    const raw = window.localStorage.getItem(KEY);
    if (!raw) return fallback;
    return { ...fallback, ...JSON.parse(raw) };
  } catch { return fallback; }
}

export function saveAISettings(s: AISettings) {
  try { window.localStorage.setItem(KEY, JSON.stringify(s)); } catch {}
}

// True when the convert feature is ready to use (has what each provider needs).
export function aiConfigured(s: AISettings): boolean {
  if (s.provider === "ollama") return !!s.model;
  if (s.provider === "custom") return !!s.baseUrl && !!s.model;
  return !!s.apiKey && !!s.model;
}
