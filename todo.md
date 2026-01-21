# Task Instructions

## Tasks

### High Priority - Critical Bugs

- [ ] **Fix attachment widget buttons**: All attachment actions failing with "Attachment not found"
  - Affected actions: publish, delete, edit
  - Confirmation dialogs appear but actions fail
  - Alert recursively pops up after edit attempt
  - Widget used across: content, events, products, gallery, etc.
  - Check `widgets/AttachmentWidget.php` and related controller actions
  - Likely issue: incorrect ID passing or route configuration
  - **WIP**: Fixed URL encoding but still getting 400 Bad Request - needs further investigation


### High Priority - Missing Features

- [WAIT] **Implement ToastHelper and ToastWidget**: Replace alerts with toast notifications
  - Library: Toastr.js (already mentioned in CLAUDE.md)
  - Create `helpers/ToastHelper.php` with methods: `success()`, `error()`, `info()`, `warning()`
  - Create `widgets/ToastWidget.php` for rendering
  - Replace "Copy link" alert with toast notification
  - Follow FlashHelper pattern for API consistency
  - Configure via `params.php` (position, duration, animations)

### Medium Priority - Enhancements

- [WAIT] **Extend Editor.js with more block types**: Add popular plugin blocks
  - Current blocks: text, heading, list, quote, image, delimiter, warning
  - Research and add: table, code, embed (YouTube/Vimeo), checklist, link tool, marker/highlight
  - Popular plugins to evaluate: @editorjs/table, @editorjs/code, @editorjs/embed, @editorjs/checklist
  - Update `web/js/editor.js` configuration
  - Add npm dependencies and rebuild assets

### Low Priority - Research & Planning

- [ ] **Clarify shop product shipping dimensions**: `admin/shop/products/create`
  - Question: Add size/dimension fields for shipping calculation?
  - Proposed fields: width, length, height, depth (fully describable package)
  - Would enable future shipping cost calculations
  - Check `models/ShopProduct.php` and migration requirements

- [ ] **Clarify pricing fields usage**: `admin/shop/products/create`
  - Question: What is the difference between price, compare_price, and cost_price?
  - Are all three fields actively used?
  - Document field purposes if intentional, or consider removing unused fields
  - pricing go on right column in view.php


- [ ] **Clarify inventory and SKU usage**: `admin/shop/products/create`
  - Question: How does inventory tracking work with SKU?
  - Document the inventory management workflow
  - Check if SKU is used for stock management or just identification

- [ ] **Create custom command for spec file processing**: `/my-spec-tool`
  - Purpose: Read specifications from `@spec/` directory with flexible per-invocation instructions
  - Pattern: `/my-spec-tool "What files/views describe the specifications?"`
  - Should accept natural language instructions as arguments
  - Examples:
    - `/my-spec-tool "Generate code from all specs"`
    - `/my-spec-tool "What files/views describe the specifications?"`
    - `/my-spec-tool "Validate spec format and report errors"`
  - Create in `.claude/commands/my-spec-tool.md`
  - Consider using Task tool with Explore agent for spec analysis



