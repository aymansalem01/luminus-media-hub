"use client";

import { useEffect, useRef } from "react";
import { X } from "lucide-react";
import { cn } from "@/lib/utils/cn";

type Props = {
  open: boolean;
  onClose: () => void;
  title: string;
  children: React.ReactNode;
  className?: string;
  dismissible?: boolean; // when false: no X, and Escape / backdrop-click are ignored
};

export default function Modal({ open, onClose, title, children, className, dismissible = true }: Props) {
  const overlayRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    function onKey(e: KeyboardEvent) {
      if (e.key === "Escape" && dismissible) onClose();
    }
    if (open) document.addEventListener("keydown", onKey);
    return () => document.removeEventListener("keydown", onKey);
  }, [open, onClose, dismissible]);

  if (!open) return null;

  return (
    <div
      ref={overlayRef}
      className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm"
      onClick={(e) => { if (dismissible && e.target === overlayRef.current) onClose(); }}
    >
      <div className={cn("card w-full max-w-lg mx-4 shadow-2xl", className)}>
        <div className="flex items-center justify-between px-6 py-4 border-b border-border">
          <span className="font-display text-xl tracking-widest text-text-primary">
            {title}
          </span>
          {dismissible && (
            <button
              onClick={onClose}
              className="text-text-muted hover:text-text-primary transition-colors"
            >
              <X size={18} />
            </button>
          )}
        </div>
        <div className="px-6 py-5">{children}</div>
      </div>
    </div>
  );
}
