/**
 * 代码块（Script Module）：语言标签、复制按钮与按需加载的 Highlight.js 高亮。
 */

import { copyText, icon, t } from "rackora/shared";

const LANGUAGE_ALIASES = {
	shell: "bash",
	sh: "bash",
	zsh: "bash",
	yml: "yaml",
	ts: "typescript",
	tsx: "typescript",
	js: "javascript",
	jsx: "javascript",
	html: "xml",
	xhtml: "xml",
	svg: "xml",
	text: "plaintext",
	txt: "plaintext",
	plain: "plaintext",
	py: "python",
	golang: "go",
	rs: "rust",
	conf: "nginx",
	docker: "dockerfile",
	toml: "ini",
	md: "markdown",
	patch: "diff",
	"php-template": "php",
	phtml: "php",
};

function findLanguageClass(element) {
	if (!element) return "";
	return Array.from(element.classList).find((item) => /^lang(uage)?-/i.test(item)) || "";
}

function languageName(code, pre) {
	const className = findLanguageClass(code) || findLanguageClass(pre);
	const raw = (className ? className.replace(/^lang(uage)?-/i, "") : "text").toLowerCase();
	return LANGUAGE_ALIASES[raw] || raw;
}

function setButtonState(button, iconName, text) {
	button.innerHTML = `${icon(iconName)}<span></span>`;
	button.querySelector("span").textContent = text;
}

function buildToolbar(code, language, lineCount) {
	const toolbar = document.createElement("div");
	toolbar.className = "code-toolbar";

	const label = document.createElement("span");
	label.textContent =
		lineCount > 1
			? `${language} · ${t("linesCount", "%s lines").replace("%s", String(lineCount))}`
			: language;

	const button = document.createElement("button");
	button.type = "button";
	button.className = "code-copy";
	const defaultLabel = t("copyCode", "Copy code");
	button.setAttribute("aria-label", defaultLabel);
	button.setAttribute("aria-live", "polite");
	setButtonState(button, "copy", t("copy", "Copy"));

	let timer = 0;
	button.addEventListener("click", async () => {
		window.clearTimeout(timer);
		try {
			await copyText(code.textContent || "");
			const copiedText = t("copied", "Copied");
			setButtonState(button, "check", copiedText);
			button.setAttribute("aria-label", copiedText);
		} catch {
			const failedText = t("copyFailed", "Copy failed");
			setButtonState(button, "x", failedText);
			button.setAttribute("aria-label", failedText);
		}
		timer = window.setTimeout(() => {
			setButtonState(button, "copy", t("copy", "Copy"));
			button.setAttribute("aria-label", defaultLabel);
		}, 1600);
	});

	toolbar.append(label, button);
	return toolbar;
}

const COLLAPSE_THRESHOLD = 24;

function buildExpandButton(wrapper, pre, index) {
	if (!pre.id) pre.id = `rackora-code-${index}`;
	const button = document.createElement("button");
	button.type = "button";
	button.className = "code-expand";
	const expandLabel = t("expandCode", "Expand code");
	const collapseLabel = t("collapseCode", "Collapse code");
	button.setAttribute("aria-controls", pre.id);
	button.setAttribute("aria-expanded", "false");
	button.textContent = expandLabel;

	button.addEventListener("click", () => {
		const collapsed = wrapper.classList.toggle("is-collapsed");
		button.setAttribute("aria-expanded", String(!collapsed));
		button.textContent = collapsed ? expandLabel : collapseLabel;
	});

	return button;
}

/**
 * 为正文中的代码块加上工具栏，并在存在已知语言时加载高亮库。
 *
 * @param {HTMLElement} content 正文容器。
 */
export async function initCodeBlocks(content) {
	const blocks = [];
	let codeIndex = 0;
	for (const pre of content.querySelectorAll("pre")) {
		const code = pre.querySelector("code");
		if (!code || pre.parentElement?.classList.contains("code-block")) continue;

		codeIndex += 1;
		const language = languageName(code, pre);
		const lineCount = (code.textContent || "").replace(/\r?\n$/, "").split(/\r?\n/).length;
		const wrapper = document.createElement("div");
		wrapper.className = "code-block";
		pre.before(wrapper);
		wrapper.append(buildToolbar(code, language, lineCount), pre);
		if (lineCount > COLLAPSE_THRESHOLD) {
			wrapper.classList.add("is-collapsed");
			wrapper.append(buildExpandButton(wrapper, pre, codeIndex));
		}
		blocks.push([code, language]);
	}

	const highlightable = blocks.filter(([, language]) => language !== "plaintext");
	if (!highlightable.length) return;

	try {
		const { default: hljs } = await import("rackora/highlight");
		for (const [code, language] of highlightable) {
			if (!hljs.getLanguage(language)) continue;
			code.classList.add(`language-${language}`);
			hljs.highlightElement(code);
		}
	} catch {
		// 高亮库加载失败时保留纯文本代码块，不影响阅读。
	}
}
