// Code blocks in articles: syntax highlighting, a language label and a copy button.
// Loaded on demand by blog.js, only on pages that contain <pre> blocks.
import hljs from "highlight.js/lib/core";
import bash from "highlight.js/lib/languages/bash";
import css from "highlight.js/lib/languages/css";
import diff from "highlight.js/lib/languages/diff";
import graphql from "highlight.js/lib/languages/graphql";
import ini from "highlight.js/lib/languages/ini";
import javascript from "highlight.js/lib/languages/javascript";
import json from "highlight.js/lib/languages/json";
import php from "highlight.js/lib/languages/php";
import phpTemplate from "highlight.js/lib/languages/php-template";
import rust from "highlight.js/lib/languages/rust";
import sql from "highlight.js/lib/languages/sql";
import typescript from "highlight.js/lib/languages/typescript";
import xml from "highlight.js/lib/languages/xml";
import yaml from "highlight.js/lib/languages/yaml";
import { t } from "./i18n";

const languages = { bash, css, diff, graphql, ini, javascript, json, php, "php-template": phpTemplate, rust, sql, typescript, xml, yaml };
Object.entries(languages).forEach(([name, definition]) => hljs.registerLanguage(name, definition));

// Extra names people write in class="language-…".
hljs.registerAliases(["shell", "sh", "zsh", "console"], { languageName: "bash" });
hljs.registerAliases(["html", "blade", "liquid", "vue"], { languageName: "xml" });
hljs.registerAliases(["env", "toml", "dotenv"], { languageName: "ini" });
hljs.registerAliases(["js", "jsx", "mjs"], { languageName: "javascript" });
hljs.registerAliases(["ts", "tsx"], { languageName: "typescript" });
hljs.registerAliases(["yml"], { languageName: "yaml" });
hljs.registerAliases(["gql"], { languageName: "graphql" });
hljs.registerAliases(["rs"], { languageName: "rust" });

const LABELS = {
  bash: "Shell", css: "CSS", diff: "Diff", graphql: "GraphQL", ini: "Config", javascript: "JavaScript", json: "JSON",
  php: "PHP", "php-template": "Blade", rust: "Rust", sql: "SQL", typescript: "TypeScript", xml: "HTML", yaml: "YAML",
};

const declaredLanguage = (code) => {
  const match = [...code.classList, ...code.parentElement.classList].join(" ").match(/(?:language|lang)-([\w-]+)/);
  return match ? match[1].toLowerCase() : null;
};

const labelFor = (declared, detected) => {
  // Keep the author's wording for aliases like "liquid" or "blade".
  const names = { liquid: "Liquid", blade: "Blade", vue: "Vue", env: ".env", toml: "TOML", tsx: "TSX", jsx: "JSX" };
  return names[declared] ?? LABELS[detected] ?? (declared ? declared.toUpperCase() : "Code");
};

const copyText = async (text) => {
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch {
    return false;
  }
};

export function enhanceCodeBlocks(root) {
  root.querySelectorAll("pre").forEach((pre) => {
    if (pre.dataset.enhanced) return;
    pre.dataset.enhanced = "true";

    // The editor sometimes stores <pre>text</pre> without an inner <code>.
    let code = pre.querySelector(":scope > code");
    if (!code) {
      code = document.createElement("code");
      code.textContent = pre.textContent;
      pre.replaceChildren(code);
    }

    const declared = declaredLanguage(code);
    const known = declared && hljs.getLanguage(declared);
    let detected = null;

    if (declared !== "text" && declared !== "plaintext") {
      const result = known
        ? hljs.highlight(code.textContent, { language: declared, ignoreIllegals: true })
        : hljs.highlightAuto(code.textContent, Object.keys(languages));
      // Auto-detection on very short snippets is guesswork; keep plain text then.
      if (known || result.relevance >= 5) {
        code.innerHTML = result.value;
        code.classList.add("hljs");
        detected = result.language ?? declared;
      }
    }

    const detectedKey = Object.keys(LABELS).find((key) => hljs.getLanguage(key)?.name === hljs.getLanguage(detected ?? "")?.name);

    const wrapper = document.createElement("div");
    wrapper.className = "code-block";
    pre.parentNode.insertBefore(wrapper, pre);

    const header = document.createElement("div");
    header.className = "code-block__header";

    const label = document.createElement("span");
    label.className = "code-block__lang";
    label.textContent = labelFor(declared, detectedKey);

    const button = document.createElement("button");
    button.type = "button";
    button.className = "code-block__copy";
    button.innerHTML = `<i class="far fa-copy" aria-hidden="true"></i><span>${t("tools.copy")}</span>`;
    button.addEventListener("click", async () => {
      const span = button.querySelector("span");
      span.textContent = (await copyText(code.textContent)) ? t("common.copied") : t("common.pressCtrlC");
      button.classList.add("is-done");
      setTimeout(() => {
        span.textContent = t("tools.copy");
        button.classList.remove("is-done");
      }, 2000);
    });

    header.append(label, button);
    wrapper.append(header, pre);

    // Keyboard users can scroll long lines.
    if (pre.scrollWidth > pre.clientWidth) pre.tabIndex = 0;
  });
}
