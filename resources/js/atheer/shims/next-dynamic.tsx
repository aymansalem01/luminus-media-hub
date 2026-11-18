// Stand-in for next/dynamic: load a component only when it is first shown.
import { lazy, Suspense, type ComponentType } from "react";

export default function dynamic<P extends object>(
  loader: () => Promise<{ default: ComponentType<P> } | ComponentType<P>>,
  options?: { loading?: () => JSX.Element | null; ssr?: boolean },
): ComponentType<P> {
  const Lazy = lazy(async () => {
    const mod: any = await loader();
    return { default: mod.default ?? mod };
  });
  const Fallback = options?.loading ?? (() => null);

  return function DynamicComponent(props: P) {
    return (
      <Suspense fallback={<Fallback />}>
        <Lazy {...(props as any)} />
      </Suspense>
    );
  };
}
