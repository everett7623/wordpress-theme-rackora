/**
 * 文章目录（Script Module）：为标题补锚点按钮，滚动时高亮当前章节，
 * 窄屏下提供底部目录抽屉。优先使用服务端已输出的目录链接。
 */

import { copyText, icon, t } from "rackora/shared";

function slugify(value) {
	return (
		value
			.trim()
			.toLowerCase()
			.replace(/[^\p{Letter}\p{Number}\s-]/gu, "")
			.replace(/[\s_]+/g, "-")
			.replace(/-+/g, "-")
			.replace(/^-|-$/g, "") || "section"
	);
}

function ensureUniqueId(base, usedIds, element) {
	let id = base;
	let counter = 2;
	for (;;) {
		const existing = document.getElementById(id);
		if (!usedIds.has(id) && (!existing || existing === element)) break;
		id = `${base}-${counter}`;
		counter += 1;
	}
	usedIds.add(id);
	return id;
}

function setActiveLink(links, targetId, sidebar) {
	let activeSidebarLink = null;
	for (const link of links) {
		const active = link.getAttribute("href") === `#${targetId}`;
		link.classList.toggle("is-active", active);
		if (active) {
			link.setAttribute("aria-current", "location");
			if (!activeSidebarLink && sidebar && sidebar.contains(link)) {
				activeSidebarLink = link;
			}
		} else {
			link.removeAttribute("aria-current");
		}
	}

	if (activeSidebarLink && sidebar.scrollHeight > sidebar.clientHeight) {
		const top = activeSidebarLink.offsetTop;
		const bottom = top + activeSidebarLink.offsetHeight;
		if (top < sidebar.scrollTop) {
			sidebar.scrollTop = Math.max(0, top - 16);
		} else if (bottom > sidebar.scrollTop + sidebar.clientHeight) {
			sidebar.scrollTop = bottom - sidebar.clientHeight + 16;
		}
	}
}

function initMobileToc(section, navigation) {
	if (document.querySelector("[data-mobile-toc]")) return;

	const toggle = document.createElement("button");
	toggle.type = "button";
	toggle.className = "mobile-toc-toggle";
	toggle.dataset.mobileToc = "toggle";
	toggle.setAttribute("aria-expanded", "false");
	toggle.setAttribute("aria-controls", "mobile-toc-panel");
	toggle.innerHTML = `${icon("list")}<span></span>`;
	toggle.querySelector("span").textContent = t("contents", "Contents");

	const panel = document.createElement("div");
	panel.id = "mobile-toc-panel";
	panel.className = "mobile-toc-panel";
	panel.hidden = true;
	panel.dataset.mobileToc = "panel";
	panel.setAttribute("role", "dialog");
	panel.setAttribute("aria-modal", "true");
	panel.setAttribute("aria-labelledby", "mobile-toc-title");
	panel.innerHTML = `<div class="mobile-toc-panel__sheet"><header><strong id="mobile-toc-title"></strong><button type="button" class="icon-button" data-mobile-toc-close>${icon("x")}</button></header><nav></nav></div>`;
	panel.querySelector("strong").textContent = t("onThisPage", "On this page");
	panel.querySelector("[data-mobile-toc-close]").setAttribute("aria-label", t("close", "Close"));
	panel.querySelector("nav").append(...Array.from(navigation.children, (node) => node.cloneNode(true)));

	const closeButton = panel.querySelector("[data-mobile-toc-close]");
	const close = (restoreFocus = false) => {
		panel.hidden = true;
		document.body.classList.remove("toc-open");
		toggle.setAttribute("aria-expanded", "false");
		if (restoreFocus) toggle.focus();
	};

	toggle.addEventListener("click", () => {
		const open = panel.hidden;
		panel.hidden = !open;
		document.body.classList.toggle("toc-open", open);
		toggle.setAttribute("aria-expanded", String(open));
		if (open) closeButton.focus();
	});
	closeButton.addEventListener("click", () => close(true));
	panel.addEventListener("click", (event) => {
		if (event.target === panel || event.target.closest("a")) close(event.target === panel);
	});
	document.addEventListener("keydown", (event) => {
		if (event.key === "Escape" && !panel.hidden) close(true);
	});
	window.matchMedia("(min-width: 961px)").addEventListener("change", (event) => {
		if (event.matches && !panel.hidden) close(false);
	});

	(section.closest(".article-sidebar") || section).after(toggle);
	document.body.append(panel);
}

/**
 * 生成或增强目录。少于两个标题时保持目录隐藏。
 *
 * @param {HTMLElement} content 正文容器。
 */
export function initTableOfContents(content) {
	const section = document.querySelector("[data-toc-container]");
	const navigation = section?.querySelector("[data-toc]");
	const headings = Array.from(content.querySelectorAll("h2, h3")).filter(
		(heading) => !heading.closest("pre, script, style, textarea") && Boolean(heading.textContent?.trim()),
	);
	if (headings.length < 2) return;

	const serverToc = Boolean(navigation && navigation.children.length);
	const serverLinks = serverToc ? Array.from(navigation.querySelectorAll("a")) : [];
	const usedIds = new Set();
	let anchorStatus = document.querySelector("[data-anchor-status]");
	if (!anchorStatus) {
		anchorStatus = document.createElement("span");
		anchorStatus.className = "screen-reader-text";
		anchorStatus.dataset.anchorStatus = "";
		anchorStatus.setAttribute("role", "status");
		anchorStatus.setAttribute("aria-live", "polite");
		document.body.append(anchorStatus);
	}

	for (const [index, heading] of headings.entries()) {
		const label = heading.textContent?.trim() || t("section", "Section");
		heading.id = ensureUniqueId(heading.id || slugify(label), usedIds, heading);

		if (serverLinks[index] && serverLinks[index].getAttribute("href") !== `#${heading.id}`) {
			serverLinks[index].setAttribute("href", `#${heading.id}`);
		}

		if (!heading.querySelector(":scope > .heading-anchor")) {
			const anchor = document.createElement("a");
			anchor.className = "heading-anchor";
			anchor.href = `#${heading.id}`;
			anchor.textContent = "#";
			const defaultLabel = t("linkTo", "Copy link to %s").replace("%s", label);
			anchor.setAttribute("aria-label", defaultLabel);
			anchor.title = defaultLabel;
			let copyTimer = 0;
			anchor.addEventListener("click", async (event) => {
				event.preventDefault();
				const targetUrl = new URL(`#${heading.id}`, window.location.href).href;
				window.history.replaceState(null, "", `#${heading.id}`);
				let copied = true;
				try {
					await copyText(targetUrl);
				} catch {
					copied = false;
				}
				const message = copied ? t("linkCopied", "Link copied") : t("copyFailed", "Copy failed");
				window.clearTimeout(copyTimer);
				anchor.classList.toggle("is-copied", copied);
				anchor.title = message;
				anchorStatus.textContent = message;
				copyTimer = window.setTimeout(() => {
					anchor.classList.remove("is-copied");
					anchor.title = defaultLabel;
					anchorStatus.textContent = "";
				}, 1600);
			});
			heading.append(anchor);
		}

		if (navigation && !serverToc) {
			const link = document.createElement("a");
			link.href = `#${heading.id}`;
			link.dataset.level = heading.tagName.slice(1);
			link.textContent = label;
			navigation.append(link);
		}
	}

	if (!section || !navigation) return;
	section.hidden = false;
	initMobileToc(section, navigation);

	const sidebar = section.closest(".article-sidebar");
	const tocLinks = Array.from(document.querySelectorAll("[data-toc] a, [data-mobile-toc] nav a"));
	let currentActiveId = "";
	let scheduled = false;
	const readHeaderHeight = () =>
		Number.parseFloat(getComputedStyle(document.documentElement).getPropertyValue("--rack-header-height")) || 62;
	let header = readHeaderHeight();

	const update = () => {
		scheduled = false;
		const marker = Math.max(header + 24, Math.min(window.innerHeight * 0.48, 520));
		let active = headings[0];
		for (const heading of headings) {
			if (heading.getBoundingClientRect().top > marker) break;
			active = heading;
		}
		if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
			active = headings.at(-1) || active;
		}
		if (active.id === currentActiveId) return;
		currentActiveId = active.id;
		setActiveLink(tocLinks, currentActiveId, sidebar);
	};
	const schedule = () => {
		if (scheduled) return;
		scheduled = true;
		window.requestAnimationFrame(update);
	};
	const onResize = () => {
		header = readHeaderHeight();
		schedule();
	};

	schedule();
	window.addEventListener("scroll", schedule, { passive: true });
	window.addEventListener("resize", onResize);
	window.addEventListener("hashchange", schedule);
}
