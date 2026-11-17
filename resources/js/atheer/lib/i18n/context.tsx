// أثير on the web: the language comes from the hub (Arabic by default) and
// switching it here switches the whole hub too.

import { createContext, useContext, useEffect, useState } from "react";
import { translations, type Lang, type TranslationKey } from "./translations";
import { getBoot } from "@/lib/web/boot";

type I18nContextValue = {
  lang: Lang;
  setLang: (l: Lang) => void;
  t: (key: TranslationKey) => string;
  dir: "ltr" | "rtl";
};

const I18nContext = createContext<I18nContextValue>({
  lang: "ar",
  setLang: () => {},
  t: (key) => key,
  dir: "rtl",
});

export function I18nProvider({ children }: { children: React.ReactNode }) {
  const [lang, setLangState] = useState<Lang>(getBoot().lang);

  function setLang(l: Lang) {
    setLangState(l);
    // Tell the hub, so its pages and the next visit use the same language.
    fetch(getBoot().localeUrl.replace("__LANG__", l), { credentials: "same-origin" }).catch(() => {});
  }

  function t(key: TranslationKey): string {
    return translations[lang][key] ?? translations.en[key] ?? key;
  }

  const dir = lang === "ar" ? "rtl" : "ltr";

  useEffect(() => {
    document.documentElement.setAttribute("dir", dir);
    document.documentElement.setAttribute("lang", lang);
  }, [lang, dir]);

  return (
    <I18nContext.Provider value={{ lang, setLang, t, dir }}>
      {children}
    </I18nContext.Provider>
  );
}

export function useI18n() {
  return useContext(I18nContext);
}
