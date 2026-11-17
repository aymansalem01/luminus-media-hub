// Stand-ins for the few next/navigation hooks ATHEER's pages use.
import { getBoot } from "@/lib/web/boot";

export function useParams<T = Record<string, string>>(): T {
  return { projectId: getBoot().projectId } as unknown as T;
}

export function usePathname(): string {
  return window.location.pathname;
}

export function useRouter() {
  return {
    push: (url: string) => { window.location.href = url; },
    replace: (url: string) => { window.location.replace(url); },
    back: () => window.history.back(),
    refresh: () => window.location.reload(),
  };
}
