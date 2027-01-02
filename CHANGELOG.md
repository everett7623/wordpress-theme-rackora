# Changelog

本项目遵循 [语义化版本](https://semver.org/lang/zh-CN/)。GitHub Release 的说明与此文件对应章节保持一致。

## [0.9.0] - 2027-01-02

### 新功能

- 新增可选「深色模式 Logo」设置（外观 → Rackora），前台自动按明暗配色与打印模式切换，并继承原图固有尺寸、`fetchpriority` 与 `alt` 语义降低 CLS
- 代码块新增行数统计，超过 24 行自动折叠并提供带 `aria-controls` / `aria-expanded` 语义的展开/收起按钮
- 正文章节 `#` 锚点支持一键复制完整链接并触发 `aria-live="polite"` 播报，且调整为标题末尾追加 DOM 顺序避免读屏器重复朗读标题
- 新增 3 套经 WCAG 对比度核验的出版级全局风格变体（`Warm Paper`、`Slate Technical`、`High Contrast`），支持深色模式保色相强调色推导及动态同步移动端 `<meta name="theme-color">`
- 新增 WordPress Playground 一键在线演示蓝图（`docs/blueprint.json`）与中英双语 README（`README.md` / `README.zh-CN.md`）

### 修复与加固

- 加固阅读计数与缓存一致性：按主键 `meta_id` 单行原子递增（兼容 MySQL 与 SQLite）并在并发首访窗口内自动清理冗余行；无外部对象缓存时将限流 Transient 收敛为 16 个有界分片降低 `wp_options` 写竞争；总阅读量缓存记录固定截止时间，增量更新不再无限续期
- 统一所有 `url` / `image` 设置项（含 `dark_logo`、`organization_logo`、备案与许可链接）的 `http(s)://` 协议前置校验，并在推广卡片、备案与版权区块中先校验转义后 URL 再输出链接
- 移除 JSON-LD `keywords` 对内部编辑字段 `_rackora_primary_keyword` 的回退输出，并在密码保护文章未解锁时隐藏商业关系披露区块
- 为 `inc/seo.php` 与 `blocks/archive-heading` 中 `get_queried_object()` 补齐 `instanceof` 类型守卫，并为新建分类页补齐索引策略字段（对齐标签页）

### 体验、无障碍与工程

- 切换明暗配色瞬间暂停过渡（`.is-switching-theme`），消除页头、卡片与画布变色不同步闪烁
- 为 `IBM Plex Sans` 补齐 Latin `unicodeRange`，移动端分享栏、图标按钮与返回顶部按钮统一提升至 `44px` 触控热区，统一分享栏过渡至 `--rack-duration` / `--rack-ease` 令牌
- 经典内容图片灯箱过滤 `<= 48px` 小图标，并补充「查看原图」链接与加载失败提示
- 将 `theme.json` 与 `styles/*.json` 的 `$schema` 更新至 `trunk/theme.json`，同步全部翻译文件并扩充 `tests/unit.php` 单元测试覆盖

## [0.8.4] - 2026-12-27

### 兼容性与修复

- 将主题声明的最低 WordPress 版本对齐至 `7.0`（匹配模板所使用的核心 `core/breadcrumbs` 区块与 `block_core_breadcrumbs_items` 过滤器）
- 修复 `robots.txt` 中站内搜索屏蔽规则落在默认空行之后导致不符合 RFC 9309 规范的问题，改为插入到 `User-agent: *` 规则组内部
- 加固阅读计数服务端防刷：反向代理场景解析 `X-Forwarded-For` 时从右向左跳过内网跳点防止首段伪造；未启用持久化对象缓存时改为单个有界 Transient 存储，防止 `wp_options` 膨胀
- 修复主题设置中「社交主页」先转义后校验导致非法文本被补全为假 `http://` 地址的问题，移除不适用于 `Organization.sameAs` 的邮箱槽位，并允许代码直接更新 `share_targets`
- 统一修复分类名、标签名、友情链接与 SEO 元标签 / JSON-LD 在包含 `&` 或引号时出现的 HTML 实体二次转义问题
- 修复正文标题 ID 与页面全局元素冲突时，前端改写标题 ID 未同步更新服务端已渲染目录链接的问题
- 优化后台「下次复核」与「访问」列排序：使用命名 `meta_query` 子句避免与插件查询冲突，并将未设置复核日期的文章固定置底
- 为建站日期、核验日期与复核日期补充 `checkdate()` 日历有效性校验，并修复多类型归档查询变量为数组时的边界异常

### 依赖与工程

- 将内建代码高亮库 `highlight.js` 升级至 `11.13.0` 并重新打包 `assets/vendor/highlight.min.js`
- 在 `scripts/validate-theme.mjs` 中新增 `languages/zh_CN.l10n.php` 与 `zh_CN.po` 全量一致校验
- 新增 `.github/workflows/ci.yml` 日常检查工作流，并将 `tests/unit.php` 单元测试扩充至 60 项回归断言

## [0.8.3] - 2026-12-08

### 修复

- 修复搜索结果页标题（`blocks/archive-heading`）、默认 Logo 回退 `alt`（`inc/setup.php`）与后台分类编辑页「精选文章」下拉项（`inc/meta.php`）在包含 `&` 或引号时出现 HTML 实体二次转义的问题
- 修复密码保护文章未解锁时，文章信息与 JSON-LD 仍统计并输出字数（`wordCount`）及估算阅读时长的问题
- 将日期归档标题生成（`rackora_date_archive_title()`）迁移至站点时区安全的 `wp_date()` + `DateTimeImmutable`，并补充非法日期回退校验

### 性能与工程

- 移除相关文章区块（`rackora/related-posts`）的 SQL `post__not_in` 排除条件，改用查 `count + 1` 后在 PHP 过滤当前文章 ID
- 统一侧栏目录链接与返回顶部按钮的 CSS 过渡至 `--rack-duration` 与 `--rack-ease` 令牌
- 完善 `.gitignore` 与 `.gitattributes` 对本地 `reports/` 巡检报告目录的排除规则，并补齐 `tests/unit.php` 回归断言（42 项）与 `CHANGELOG.md` 版本参考链接

## [0.8.2] - 2026-12-07

### 修复

- 修复前端文章目录（`assets/js/post-toc.js`）未过滤空标题及 `<pre>`/`<script>`/`<style>`/`<textarea>` 内标题标签导致与服务端锚点不一致的问题
- 修复密码保护文章未解锁时仍渲染顶部阅读进度条的问题
- 为无 `alt` 文本的经典内容灯箱图片补齐 `aria-label` 无障碍名称，并支持通过 `data-no-lightbox` 跳过灯箱绑定

### 性能与工程

- 消除每次请求在 `init` 阶段执行 `glob()` 磁盘扫描的开销，改用静态区块/样式清单并在 `scripts/validate-theme.mjs` 中强制校验清单与目录一致
- 优化阅读进度条脚本，通过缓存 `maxScroll` 与 `ResizeObserver` 避免滚动期间重复读取 `scrollHeight` 触发布局回流
- 在 `.github/workflows/release.yml` 发布流水线中接入 `php tests/unit.php` 自动回归测试

## [0.8.1] - 2026-12-03

### 视觉与排版精修

- 沉淀项目级设计规范文档 `docs/DESIGN.md`，融合出版级排版、微交互与去 AI 味设计原则（不打包进发行 ZIP）
- 全局引入统一缓动与复合微阴影令牌（`--rack-ease`、`--rack-duration`、`--rack-shadow-xs`/`sm`）并优化深浅色模式字体抗锯齿，提升卡片、侧栏与代码块的纸面层次感
- 标题系启用 `text-wrap: balance`，正文段落、引用与图注启用 `text-wrap: pretty` 减少孤字；分页状态、文章卡片元数据与正文表格启用 `tabular-nums` 等宽数字对齐
- 为图标按钮、分页链接、代码复制按钮、标题锚点、正文链接与表格行补齐平滑过渡与克制 `:active` 触感反馈（完整遵循 `prefers-reduced-motion`）
- 新增出版级静态架构图 / 流程图容器样式（`.rackora-diagram` 与 `figure:has(> svg)`），并适配深浅色与打印分页防截断

## [0.8.0] - 2026-12-02

### 新功能

- Highlight.js 高亮语言包补齐 `php`、`markdown`、`diff`（共 20 种语言），并在前端代码模块补充 `md`、`patch`、`php-template`、`phtml` 别名
- 文章复核提醒（`_rackora_review_due`）落地：后台文章列表新增可排序的「下次复核」列与复核状态筛选器（已过期 / 14 天内到期 / 待复核 / 已设复核日期），并新增仪表盘「待复核文章」小组件
- 主题设置页（外观 → Rackora）新增「缓存维护」区域，支持一键刷新页面模板映射与全站总阅读数 Transient 缓存

### 工程与测试

- 新增零依赖核心纯函数单元测试（`tests/unit.php`，可通过 `pnpm test` 或 `php tests/unit.php` 运行），覆盖 `rackora_plain_text()`、`rackora_slugify_heading()`、`rackora_inject_heading_ids()`、`rackora_apply_heading_outline_ids()`、`rackora_client_ip()`、`rackora_guess_social_platform()`、`rackora_review_due_status()` 与 `rackora_sanitize_post_meta()`
- 为 `rackora_slugify_heading()` 补充无 `mbstring` 扩展环境下的 `strtolower()` 兜底兼容
- 同步更新 `rackora.pot`、`zh_CN.po`、`zh_CN.mo` 与 `zh_CN.l10n.php` 翻译文件

## [0.7.0] - 2026-12-01

### 新功能

- 后台文章与页面列表新增「访问」阅读数列并支持升序/降序排序（遵从阅读计数开关与「仅统计文章阅读数」设置，且保留 0 访问记录不丢失）
- 主题设置页（外观 → Rackora）中的组织 Logo 图片字段新增缩略图实时预览与「移除图片」按钮
- Open Graph 补齐 `og:image:width` 与 `og:image:height` 尺寸标签，文章 JSON-LD 的 `image` 升级为带尺寸信息的 `ImageObject`

### 性能与体验

- 为 `rackora_option()` 增加请求内静态缓存并挂载 `rackora_settings` 增删改钩子自动重置，消除单次页面渲染中的重复选项查询
- 代码块复制按钮同步更新 `aria-label` 并增加 `aria-live="polite"` 播报，提升键盘与屏幕阅读器体验
- 优化文章版权声明（`rackora/post-license`）在中等屏宽下的网格与折行表现，避免较长许可协议名被截断

## [0.6.7] - 2026-11-27

### 修复

- 修复 WordPress 原生代码块（`core/code`）通过「附加 CSS 类」设置语言（如 `language-php`）时，因类名输出在 `<pre>` 而非 `<code>` 导致语法高亮失效的问题，同时支持不区分大小写匹配 `lang-`/`language-` 前缀
- 修复页脚导航、分类/标签/日期面包屑索引项与分类索引页简介在包含 `&`、引号时出现 HTML 实体二次转义的问题
- 修复分类索引区块（`rackora/term-index`）丢失三级及以下嵌套子分类的问题，现自动追溯归入对应顶级分类展示

### 性能与无障碍

- 优化 `rackora_views_trackable()` 在关闭阅读计数时提前短路返回，避免在文章列表中多余调用 `get_post()`
- 为 `rackora_annotate_content_headings()` 增加 `post_password_required()` 短路，避免误处理密码保护表单中的标题标签
- 修复搜索输入框（`.wp-block-search__input:focus`）覆盖 `outline: none` 导致键盘聚焦环丢失的问题

## [0.6.6] - 2026-11-25

### 修复

- 修复密码保护文章未解锁时，侧栏最新评论区块（`rackora/post-recent-comments`）仍输出评论摘录的问题
- 修复首页标题区（`rackora/home-heading`）与关于页默认导语在站点名或副标题含 `&`、引号时出现 HTML 实体二次转义的问题
- 修复文章编辑器「Rackora」元数据面板更新单个字段时整包提交 `meta` 对象可能与其他插件字段冲突的问题，改为增量更新
- 修复打印带代码块的技术文章时，代码块与语法高亮 token 沿用深色模式浅色文字导致白纸不可读以及长行被截断的问题，并在打印时隐藏标题锚点 `#`

### 无障碍与体验

- 修复评论表单输入框 `:focus` 覆盖 `outline: none` 导致键盘聚焦复选框时焦点环不可见的问题
- 为移动端目录抽屉补齐 `role="dialog"`、`aria-modal="true"` 与 `aria-labelledby` 语义，并在视口切换至桌面端时自动关闭抽屉避免锁死页面滚动
- 返回顶部按钮响应系统 `prefers-reduced-motion: reduce` 偏好，减弱动态效果时改用即时回顶

## [0.6.5] - 2026-11-24

### 修复

- 修复密码保护文章或页面未输入密码时，服务端目录区块（`rackora/post-toc`）仍暴露正文 `<h2>`/`<h3>` 章节标题的问题
- 修复正文包含空标题时，`rackora_apply_heading_outline_ids()` 未同步跳过空标题导致后续章节锚点 ID 顺序错位的问题
- 新增 `rackora_plain_text()` 统一纯文本解码，修复文章卡片摘要、归档标题、文章导语与侧栏评论摘录的 HTML 实体二次转义乱码，以及 Open Graph、JSON-LD 与分享链接中的实体字面量泄露
- 修复日期归档页 JSON-LD `CollectionPage.name` 与面包屑末级混入站点名与分页后缀的问题，并消除 `rackora_render_json_ld()` 重复计算 SEO 上下文与重复解析日期参数
- 修复「静态首页 + 独立文章页（Posts Page）」模式下，归档标题区块（`rackora/archive-heading`）未优先读取文章页手动摘要的问题

### 性能与体验

- 按页面类型裁剪 `<head>` 内联配置（`#rackora-config`）：非单篇页面仅输出配色切换所需文案，不再输出文章页专用文案、阅读计数接口与 `wp_rest` Nonce；单篇页面仅在开启阅读计数且已登录时生成 Nonce
- 补齐经典内容图片放大灯箱的键盘可访问性：可放大图片支持 `Tab` 聚焦与 `Enter` / `Space` 打开，关闭后自动将焦点归还至触发图片

## [0.6.4] - 2026-11-24

### 修复

- 修复普通独立页面与索引页的 Open Graph `og:type` 被误标为 `article` 的问题（仅文章输出 `article`，关于页为 `profile`，其余独立页面统一为 `website`）
- 修复标题锚点注入与目录大纲正则可能误匹配 `<pre>`、`<script>`、`<style>`、`<textarea>` 内部字面量 `<h2>`/`<h3>` 标签的问题
- 修复站点统计区块（`rackora/site-stats`）统计分类总数时包含空分类导致与侧栏分类列表数量不一致的问题

### 性能与体验

- 优化区块注册启动开销：将 `window.rackoraEditor` 编辑器配置采集与序列化下沉至 `enqueue_block_editor_assets` 钩子，消除前台每次请求中 21 次多余的 `block.json` 磁盘读取与 JSON 编解码
- 精准收敛页面模板缓存（`rackora_template_pages`）失效条件，仅在 `page` 类型内容变更时刷新
- 精准收敛全站总阅读量缓存（`rackora_total_views`）失效条件，仅在内容状态跨越 `publish` 边界或已发布内容删除时清理
- 文章卡片在摘要为空时不再输出空白 `<p class="post-entry__excerpt">` 元素

## [0.6.3] - 2026-11-23

### 修复

- 修复文章标题含 `&`、引号等 HTML 实体时，服务端目录（TOC）二次转义乱码且锚点 ID 混入 `amp` 的问题，并改用 `mb_strtolower()` 正确处理非 ASCII 大写字母
- 修复密码保护文章（Password-Protected Post）在文章导语、`<meta name="description">` 与 JSON-LD 中泄露手动摘要或正文内容的问题
- 修复移动端多层嵌套评论回复缩进过深导致正文挤压变形的问题，窄屏下收敛缩进与头像列宽并限制深层嵌套继续缩进
- 修复友情链接页模板（`template-links`）缺失正文区块（`core/post-content`）导致后台填写的友链交换须知前台不显示的问题

### 性能与体验

- 优化文章列表封面图加载策略：当前页面首张封面图启用 `loading="eager"` 与 `fetchpriority="high"` 加速首屏 LCP，其余卡片保持懒加载
- 404 错误页新增居中站内搜索框，便于访客快速检索找回目标内容

## [0.6.2] - 2026-11-19

### 修复

- 修复深色模式下打印文章页面时，正文、标题与引用因沿用深色 CSS 变量导致白纸打印几乎不可见的问题，在 `@media print` 中强制重置全部打印配色变量
- 修复超长文章或文档页的吸顶侧栏（`.article-sidebar`）超出视口高度时底部目录被截断且无法滚动的问题
- 修复手动切换明暗模式后移动端 `<meta name="theme-color">` 状态栏颜色未联动更新以及与实际纸张背景存在色差的问题（统一为 `#f4f6f4` / `#111312` 并随配色实时同步）
- 修复代码块语言类名区分大小写导致大写标识（如 `language-YAML`、`language-Bash`）高亮失效的问题，并补充 `docker`、`toml`、`jsx`、`tsx`、`svg`、`xhtml`、`txt`、`plain` 等常用别名

### 性能与体验

- 优化文章目录滚动监听（`assets/js/post-toc.js`）：缓存目录链接集合并按激活章节 ID 变更去重，同时在桌面端侧栏可滚动时自动将当前激活目录项滚入视野内
- 优化返回顶部按钮（`assets/js/theme.js`）：接入 `requestAnimationFrame` 合帧与显隐阈值去重，减少高频滚动时的重复 DOM 操作

## [0.6.1] - 2026-11-17

### 修复

- 修复阅读量限流函数 `rackora_client_ip()` 直接信任外部代理头可能被伪造绕过防刷限制的问题；改为默认以 `REMOTE_ADDR` 为准，仅在来源属于内网/保留网段或通过 `rackora_trust_proxy_headers` 过滤器显式开启时解析代理转发头
- 修复文章目录区块（`rackora/post-toc`）在独立页面（Page）前台仍被跳过渲染的问题，现已支持在页面中展示目录
- 修复正文含短代码输出标题时，目录大纲（`rackora_post_heading_outline()`）未执行短代码导致标题与大纲映射错位的问题

### 性能

- 为 `rackora_settings_defaults()` 与 `rackora_detected_seo_plugin()` 增加请求内静态缓存，消除单次渲染中的重复计算与插件状态遍历
- 为分类/标签汇总区块（`rackora/term-index`）与友情链接区块（`rackora/friend-links`）的 `get_terms()` 查询关闭多余的 Term Meta 缓存预热
- 为后台分类编辑页「精选文章」列表查询关闭多余的 Post Meta 与分类法词元缓存预热

### 体验

- 图片放大灯箱支持点击放大后的图片本身直接关闭，并增加 `zoom-out` 光标提示
- 移动端目录抽屉开启时自动聚焦关闭按钮，通过关闭按钮或 `Escape` 退出时自动将焦点归还至目录触发按钮

## [0.6.0] - 2026-11-10

### 修复

- 修复侧栏多级分类列表（含子分类 `.children`）缺少 `flex-wrap: wrap` 导致父分类与子分类挤压在同一行的问题
- 修复静态页面（Page）未加载正文增强脚本导致代码块语法高亮与复制按钮、宽表格滚动包装、图片灯箱、分享栏复制按钮及页面阅读量统计失效的问题
- 修复文章包含同步样板（`<!-- wp:block`）或短代码输出标题时，目录大纲（`rackora_post_heading_outline`）因过早短路而误判为空的问题
- 修复文章状态变更（移入回收站、转为草稿）或删除时，全站总阅读量（`rackora_total_views`）Transient 缓存未同步清理的问题
- 修复归档标题区块（`rackora/archive-heading`）读取索引页面手动摘要时未剥离 HTML 标签的问题

### 性能

- 优化文章系列区块（`rackora/post-series`）查询：改为仅拉取文章 ID 数组（`fields => ids`）与必要元数据排序，切片后再按需预热目标文章缓存，避免拉取最多 100 篇文章的完整 `post_content`
- 优化归档时间线（`rackora/archives-timeline`）自定义查询，显式关闭无需使用的 Post Meta 缓存预热（`update_post_meta_cache => false`）
- 优化相关文章区块（`rackora/related-posts`）查询，显式关闭无需使用的 Post Meta 与分类法词元缓存预热

### 功能

- 日期归档页（`is_date()`）面包屑导航在站点存在「归档」索引页（`page-archives` 模板）时自动挂载归档页层级
- 日期归档页补齐 `CollectionPage` 与 `BreadcrumbList` Schema.org JSON-LD 结构化数据输出
- 阅读量服务端防刷限流新增 `rackora_client_ip()` 识别，兼容 Cloudflare / 反向代理转发头并提供 `rackora_client_ip` 过滤器

## [0.5.1] - 2026-11-09

### 修复

- 修复 `languages/zh_CN.mo` 编译产物丢失带 `msgctxt` 上下文、复数形式与转义引号词条的问题，并补齐 `zh_CN.po` 与 `rackora.pot` 缺失的 6 条历史词条
- 修复普通独立页面在使用 `<!--nextpage-->` 分页时 Canonical URL 被错误覆写为归档分页格式（`/page/N/`）的问题
- 修复朴素固定链接（`?m=YYYYMMDD`）下日期归档页无法解析年份与月份导致缺失全部 SEO 标签的问题
- 修复「静态首页 + 独立文章页（Posts Page）」模式下，文章页未读取自身页面的自定义 SEO 标题、SEO 描述、摘要、特色图片与 `noindex` 设置的问题
- 修复通过 REST API 或快速编辑单独变更 `_wp_page_template` 元数据时页面模板映射缓存未即时刷新的问题

### 变更

- 校验脚本 `scripts/validate-theme.mjs` 增加 PHP 翻译词条覆盖率检查以及 `zh_CN.po` 与 `zh_CN.mo` 键值一致性检查

## [0.5.0] - 2026-10-30

### 修复

- 修复文章无评论时最新评论区块在侧栏仍渲染空白占位，且当侧栏无内容时自动折叠单栏布局
- 修复文章卡片与文章元信息在「仅统计文章阅读数」开启后仍对页面渲染阅读数
- 修复站点总阅读数未过滤已发布状态以及未遵从「仅统计文章阅读数」过滤条件，并在设置保存时及时清理总阅读数缓存
- 修复归档时间线年份标题在含 WordPress 管理栏时吸顶偏移重叠（补齐 `--rack-admin-bar`）
- 修复多页页面在静态首页模式下分页检测回退及归档模板多页标题分页后缀缺失

### 性能

- 优化页面模板映射为单次批量预解析并接入 Transient 缓存与文章保存/删除联动失效机制
- 优化字数估算与阅读时长计算，避免重复正则剥离正文字符
- 优化文章大纲解析与正文标题锚点注入，在正文不含标题标签时直接短路跳过正则匹配
- 优化默认 Logo 回退图片输出属性，增加 `fetchpriority="high"` 提高 LCP 得分
- 优化目录滚动监听逻辑，缓存页头高度避免每帧重复触发 `getComputedStyle` 样式重排

### 功能

- 文章与页面侧栏新增「SEO 描述」（`_rackora_seo_description`）自定义元字段，并在主题 SEO 输出中优先使用
- 独立页面现支持配置「SEO 标题」、「SEO 描述」与「搜索索引策略」（noindex）
- 结构化数据增强：文章输出 `wordCount`、`articleSection` 与 `keywords`；分类/标签归档输出 `CollectionPage` + `BreadcrumbList`；作者页输出 `ProfilePage`
- 社交卡片增强：自动补齐 `og:image:alt` 与 `twitter:image:alt`；单篇文章输出 `article:section` 与 `article:tag`

## [0.4.1] - 2026-10-30

### 变更

- 对齐 Halo 版主题封面与品牌图标：更新 `screenshot.png`（1200×900）、`docs/marketplace-cover.png` 与多尺寸品牌 Logo（`docs/rackora-logo-*.png`、`docs/rackora-mark.svg`）

## [0.4.0] - 2026-10-30

只收各站点都适用的缺口：无 SEO 插件时主题应输出完整描述与标题；有插件时 SEO 让位，统计仍由站点自己开关。站点运营向的草稿链隐藏、默认 noindex 作者页、检测到插件就关统计，不进入通用主题。

### 修复

- 主题 SEO 补齐缺失的 `<meta name="description">`（此前只写了 og/twitter description）
- `og:locale` 改为 `zh-CN` 这类连字符形式
- `robots.txt` 缺少 `User-agent` 分组时补齐 WordPress 默认规则

### 功能

- 文章侧栏增加「SEO 标题」，用于文档标题与 Open Graph（有 SEO 插件时忽略）
- 搜索结果 `noindex,follow`；主题接管 SEO 时 `robots.txt` 屏蔽 `/?s=` 与 `/search/`
- 统计可选排除已登录用户（默认开启，与常见分析工具一致）

## [0.3.0] - 2026-10-29

### 修复

- 静态首页的 Open Graph `og:type` 不再误标为 `article`，统一为 `website`
- 文档标题过滤器仅在主题 SEO 生效时运行，避免与 SEO 插件抢标题
- SEO 插件检测改为优先判断插件是否激活，再回退到运行时常量
- 分享栏增加「使用主题默认」开关：可显式关闭全部平台；设置页全不选不再被误当成「未提交」
- 阅读数 REST 接口按 IP + 文章限流（1 小时），降低刷量风险

### 性能

- 文章脚本（目录 / 代码高亮 / 阅读进度）仅在 `post` 类型加载
- 分类汇总一次查询后按父子分组，消除 N+1
- 归档时间线预热本页分类缓存

### 功能

- 文章目录改为服务端输出大纲，前台脚本负责锚点、高亮与移动端抽屉
- WebSite JSON-LD 增加 `SearchAction`
- 文章侧栏可设置「暂不索引」；分类支持索引策略（对齐标签）
- 设置项「仅统计文章阅读数」

## [0.2.0] - 2026-10-28

### 功能

- 去掉「网站地区」与 `geo.region` 输出
- 主题设置新增：建站日期、ICP / 公网安备、默认许可、默认分享平台、推广披露文案
- 社交主页改为平台预设槽 +「其他」地址，仍输出为 Organization `sameAs`；兼容旧版每行一个 URL
- 备案、站点统计、版权声明、分享栏、推广位在区块属性为空时回退到主题设置

## [0.1.0] - 2026-10-16

### 新增

- 首个面向 WordPress 的 Rackora 区块主题发布
- 全站编辑模板与模式、自定义区块、浅色 / 深色配色、页面级 SEO 与可选分析脚本

[0.9.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.9.0
[0.8.4]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.8.4
[0.8.3]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.8.3
[0.8.2]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.8.2
[0.8.1]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.8.1
[0.8.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.8.0
[0.7.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.7.0
[0.6.7]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.7
[0.6.6]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.6
[0.6.5]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.5
[0.6.4]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.4
[0.6.3]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.3
[0.6.2]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.2
[0.6.1]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.1
[0.6.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.6.0
[0.5.1]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.5.1
[0.5.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.5.0
[0.4.1]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.4.1
[0.4.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.4.0
[0.3.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.3.0
[0.2.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.2.0
[0.1.0]: https://github.com/everett7623/wordpress-theme-rackora/releases/tag/v0.1.0
