# Rackora 设计规范（DESIGN.md）

本文档沉淀 Rackora 主题的视觉审美、排版工艺、微交互与静态图表规范，融合 Hallmark、UI/UX Pro Max、Taste Skill、Jakub's Skills 与 Diagram Design 中契合独立出版与技术写作的核心原则，作为后续迭代的统一准绳。

---

## 1. 定位与「去 AI 味」红线

Rackora 面向独立博客、知识库与技术写作，遵循**安静、低视觉噪音、内容优先**的出版式美学：

- **禁止视觉噪音**：严禁蓝紫霓虹渐变、大面积装饰性发光球体（glow blobs）、厚重玻璃拟态卡片堆叠、赛博风或暗黑科技风。
- **拒绝模板化套话**：不堆砌千篇一律的三列居中图标卡片、不给所有标题强加花哨徽章、不使用虚构数据或无意义占位图。
- **零重型前台依赖**：不引入 3D 滚动运镜框架、前端 CSS/UI 重型库或阻塞渲染的动画脚本。

---

## 2. 色彩与表面层次

所有颜色统一通过 `theme.json` 调色板与 `assets/css/theme.css` 语义令牌输出，严格区分浅色与深色模式：

- **纸面与表面**：`--rack-paper`（页面底色）→ `--rack-surface`（卡片/面板表面），搭配 1px `--rack-line` / `--rack-line-strong` 细描边形成自然边界。
- **克制微阴影**：
  - `--rack-shadow-xs` / `--rack-shadow-sm`：浅色模式采用极低透明度的自然灰黑投影；深色模式转为极淡顶部内高光描边（`inset 0 1px 0 rgb(255 255 255 / 4%)`）与收敛底影，避免发脏或发光。
- **语义强调色**：仅将 `--rack-accent`（墨绿，可由用户在站点编辑器覆盖）用于链接、当前状态与主要操作；`--rack-signal` / `--rack-amber` 仅用于警示、价格或商业披露。
- **无障碍对比度**：正文与背景保持 WCAG AA 以上对比度；键盘焦点统一使用 `:focus-visible` 清晰聚焦环，禁止以 `outline: none` 抹除焦点提示。

---

## 3. 排版与微工艺

- **字体组合**：正文字体 `IBM Plex Sans` + 展示标题 `Source Serif 4` + 等宽代码 `ui-monospace`，配合 `-webkit-font-smoothing: antialiased` 与 `-moz-osx-font-smoothing: grayscale` 保证深浅色下的字形锐利。
- **均衡折行与防孤字**：
  - 标题系（`.article-title`、`.section-heading__title`、`.post-entry__title`、`.article-content h2/h3/h4`）启用 `text-wrap: balance`。
  - 长文段落、引用块与图注（`.article-content p`、`blockquote`、`figcaption`）启用 `text-wrap: pretty`，减少行尾孤字。
- **等宽对齐数字（Tabular Numerals）**：分页页码、日期、阅读数、评论数、统计数字与表格数据统一启用 `font-variant-numeric: tabular-nums`，保证纵向对齐如印刷排表。
- **最佳行长**：正文容器宽度 `760px`，正文 `1.02rem` / 行高 `1.85`，兼顾中英文混排可读性。

---

## 4. 动效与微交互标尺

- **统一缓动与时长**：
  - `--rack-ease: cubic-bezier(0.22, 1, 0.36, 1)`（轻盈减速，无弹性回弹）
  - `--rack-duration: 180ms`
- **克制交互反馈**：图标按钮、分页链接、代码复制按钮、标题锚点与卡片链接均提供平滑的颜色/边框/透明度过渡；可点击按钮提供极轻微的 `:active { transform: scale(0.97); }` 触感反馈。
- **尊重减弱动态偏好**：`@media (prefers-reduced-motion: reduce)` 下全局关闭平滑滚动、过渡与关键帧动画。

---

## 5. 出版级静态图表与 SVG 规范

技术写作文章中嵌入架构图、流程图或数据图时，优先使用内联 `<svg>` 或高清静态图，放入 `<figure class="rackora-diagram">`（或原生 `<figure>` 内直接放置 `<svg>`）：

- 自动获得纯净 `--rack-surface` 画布、1px `--rack-line` 边框、`--rack-shadow-xs` 微阴影、舒适内边距与自适应居中；
- 图注（`<figcaption>`）与正文图注保持一致的字号与留白节奏；
- 打印模式下自动避免跨页断裂（`break-inside: avoid`）并转为纯白底、细灰框，保证纸面输出清晰。

---

## 6. 外部设计技能取舍记录

| 技能来源 | 适用状态 | 说明 |
| :--- | :--- | :--- |
| Hallmark | 已吸收 | 去 AI 味底线、真实内容优先、克制结构 |
| UI/UX Pro Max | 已吸收 | 语义令牌、对比度与可访问性、状态反馈 |
| Taste Skill | 已吸收 | 出版级构图密度与克制层次 |
| Jakub's Skills | 已吸收 | `text-wrap`、`tabular-nums`、抗锯齿、微阴影与平滑缓动 |
| Diagram Design | 已吸收 | 出版级静态 SVG/图表容器样式（`.rackora-diagram`） |
| Scroll World / Frontend Slides / Archify / AI Website Cloner / Stitch | 不进入主题前台 | 3D 滚动运镜与外部创作工作流不符合轻量化博客主题运行时定位 |
