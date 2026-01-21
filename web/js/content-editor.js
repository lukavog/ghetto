/**
 * Content Block Editor
 *
 * Wrapper for Editor.js with custom block types and form integration.
 * Supports multiple editor instances on the same page.
 */
console.log('[ContentEditor] Script loaded. EditorJS available:', typeof EditorJS);

var ContentEditor = (function() {
    'use strict';

    // Store multiple editor instances
    var editors = {};
    var DEBUG = false;  // Can be overridden per-instance via config.debug

    function log(msg, data) {
        if (DEBUG) {
            if (data !== undefined) {
                console.log('[ContentEditor] ' + msg, data);
            } else {
                console.log('[ContentEditor] ' + msg);
            }
        }
    }

    /**
     * Default configuration
     */
    var defaults = {
        holder: 'editorjs',
        hiddenInput: 'content-blocks-data',
        placeholder: 'Start writing your content...',
        imageUploadUrl: null,
        autofocus: true,
        allowedBlocks: {
            // Original blocks
            heading: true,
            paragraph: true,
            list: true,
            quote: true,
            image: true,
            delimiter: true,
            callout: true,
            // New blocks
            table: false,
            code: false,
            embed: false,
            checklist: false,
            link: false,
            raw: false,
            nestedList: false,
            attaches: false,
            // Inline tools
            marker: false,
            inlineCode: false,
            underline: false
        }
    };

    /**
     * Initialize an editor instance
     */
    function init(options) {
        var config = Object.assign({}, defaults, options || {});
        var holderId = config.holder;

        // Enable debug mode if specified in config
        if (config.debug === true) {
            DEBUG = true;
        }

        log('=== INIT CALLED for ' + holderId + ' ===');

        if (typeof EditorJS === 'undefined') {
            console.error('[ContentEditor] FATAL: EditorJS is not defined!');
            return null;
        }

        // Get the hidden input element
        var hiddenInput = document.getElementById(config.hiddenInput);
        if (!hiddenInput) {
            console.error('[ContentEditor] Hidden input not found:', config.hiddenInput);
            return null;
        }

        // Check holder element
        var holderEl = document.getElementById(holderId);
        if (!holderEl) {
            console.error('[ContentEditor] Holder element not found:', holderId);
            return null;
        }

        // Parse existing blocks from hidden input
        var initialData = parseInitialData(hiddenInput);
        log('Initial data:', initialData);

        // Build tools configuration
        var tools = buildToolsConfig(config);

        // Create instance object
        var instance = {
            config: config,
            hiddenInput: hiddenInput,
            editor: null
        };

        try {
            instance.editor = new EditorJS({
                holder: holderId,
                placeholder: config.placeholder,
                autofocus: config.autofocus,
                tools: tools,
                data: initialData,
                onChange: function(api, event) {
                    saveData(instance);
                },
                onReady: function() {
                    log('Editor ready: ' + holderId);
                    setupFormHandler(instance);
                }
            });

            // Store instance
            editors[holderId] = instance;
            log('Editor created for: ' + holderId);

            return instance;
        } catch (e) {
            console.error('[ContentEditor] Error creating EditorJS:', e);
            return null;
        }
    }

    /**
     * Parse initial data from hidden input
     */
    function parseInitialData(hiddenInput) {
        var data = { blocks: [] };

        if (hiddenInput && hiddenInput.value) {
            try {
                var parsed = JSON.parse(hiddenInput.value);

                if (parsed.blocks && Array.isArray(parsed.blocks)) {
                    data.blocks = parsed.blocks.map(function(block) {
                        var editorType = mapBlockType(block.type);
                        var editorData = reverseTransformBlockData(editorType, block.data || {});
                        return {
                            id: block.id || generateBlockId(),
                            type: editorType,
                            data: editorData
                        };
                    });
                } else if (Array.isArray(parsed)) {
                    data.blocks = parsed.map(function(block) {
                        var editorType = mapBlockType(block.type);
                        var editorData = reverseTransformBlockData(editorType, block.data || {});
                        return {
                            id: block.id || generateBlockId(),
                            type: editorType,
                            data: editorData
                        };
                    });
                }
            } catch (e) {
                log('Could not parse initial data', e);
            }
        }

        return data;
    }

    /**
     * Map our block types to Editor.js types
     */
    function mapBlockType(type) {
        var mapping = {
            'heading': 'header',
            'header': 'header',
            'paragraph': 'paragraph',
            'text': 'paragraph',
            'list': 'list',
            'quote': 'quote',
            'blockquote': 'quote',
            'image': 'image',
            'divider': 'delimiter',
            'delimiter': 'delimiter',
            'callout': 'warning',
            'warning': 'warning'
        };
        return mapping[type] || type;
    }

    /**
     * Map Editor.js types back to our format
     */
    function unmapBlockType(type) {
        var mapping = {
            'header': 'heading',
            'paragraph': 'paragraph',
            'list': 'list',
            'quote': 'quote',
            'image': 'image',
            'delimiter': 'divider',
            'warning': 'callout'
        };
        return mapping[type] || type;
    }

    /**
     * Transform stored block data back to Editor.js format
     */
    function reverseTransformBlockData(type, data) {
        switch (type) {
            case 'header':
                return {
                    text: data.text || '',
                    level: data.level || 2
                };
            case 'paragraph':
                return {
                    text: data.text || ''
                };
            case 'list':
                return {
                    items: data.items || [],
                    style: data.ordered ? 'ordered' : 'unordered'
                };
            case 'quote':
                return {
                    text: data.text || '',
                    caption: data.citation || '',
                    alignment: 'left'
                };
            case 'image':
                return {
                    file: { url: data.url || '' },
                    caption: data.caption || '',
                    withBorder: data.withBorder || false,
                    stretched: data.stretched || false,
                    withBackground: data.withBackground || false
                };
            case 'warning':
                return {
                    title: data.title || '',
                    message: data.text || ''
                };
            case 'delimiter':
                return {};
            default:
                return data;
        }
    }

    /**
     * Generate a unique block ID
     */
    function generateBlockId() {
        return 'block_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    /**
     * Build Editor.js tools configuration
     */
    function buildToolsConfig(config) {
        var tools = {};

        if (config.allowedBlocks.heading) {
            tools.header = {
                class: Header,
                inlineToolbar: true,
                config: {
                    placeholder: 'Enter a heading',
                    levels: [2, 3, 4],
                    defaultLevel: 2
                }
            };
        }

        if (config.allowedBlocks.paragraph) {
            tools.paragraph = {
                class: Paragraph,
                inlineToolbar: true,
                config: {
                    placeholder: 'Enter text...'
                }
            };
        }

        if (config.allowedBlocks.list) {
            tools.list = {
                class: List,
                inlineToolbar: true,
                config: {
                    defaultStyle: 'unordered'
                }
            };
        }

        if (config.allowedBlocks.quote) {
            tools.quote = {
                class: Quote,
                inlineToolbar: true,
                config: {
                    quotePlaceholder: 'Enter a quote',
                    captionPlaceholder: 'Quote author'
                }
            };
        }

        if (config.allowedBlocks.image && typeof ImageTool !== 'undefined') {
            tools.image = {
                class: ImageTool,
                config: {
                    endpoints: {
                        byFile: config.imageUploadUrl || '/admin/content/upload-image',
                        byUrl: config.imageUploadUrl || '/admin/content/upload-image-by-url'
                    },
                    field: 'image',
                    types: 'image/*',
                    captionPlaceholder: 'Image caption'
                }
            };
        }

        if (config.allowedBlocks.delimiter && typeof Delimiter !== 'undefined') {
            tools.delimiter = {
                class: Delimiter
            };
        }

        if (config.allowedBlocks.callout && typeof Warning !== 'undefined') {
            tools.warning = {
                class: Warning,
                inlineToolbar: true,
                config: {
                    titlePlaceholder: 'Title',
                    messagePlaceholder: 'Message'
                }
            };
        }

        // New block tools
        if (config.allowedBlocks.table && typeof Table !== 'undefined') {
            tools.table = {
                class: Table,
                inlineToolbar: true,
                config: {
                    rows: 2,
                    cols: 3
                }
            };
        }

        if (config.allowedBlocks.code && typeof CodeTool !== 'undefined') {
            tools.code = {
                class: CodeTool,
                config: {
                    placeholder: 'Enter code...'
                }
            };
        }

        if (config.allowedBlocks.embed && typeof Embed !== 'undefined') {
            tools.embed = {
                class: Embed,
                config: {
                    services: {
                        youtube: true,
                        vimeo: true,
                        twitter: true,
                        instagram: true,
                        codepen: true,
                        github: true
                    }
                }
            };
        }

        if (config.allowedBlocks.checklist && typeof Checklist !== 'undefined') {
            tools.checklist = {
                class: Checklist,
                inlineToolbar: true
            };
        }

        if (config.allowedBlocks.link && typeof LinkTool !== 'undefined') {
            tools.linkTool = {
                class: LinkTool,
                config: {
                    endpoint: config.linkEndpoint || '/admin/content/fetch-link-meta'
                }
            };
        }

        if (config.allowedBlocks.raw && typeof RawTool !== 'undefined') {
            tools.raw = {
                class: RawTool,
                config: {
                    placeholder: 'Enter raw HTML...'
                }
            };
        }

        if (config.allowedBlocks.nestedList && typeof NestedList !== 'undefined') {
            tools.nestedList = {
                class: NestedList,
                inlineToolbar: true,
                config: {
                    defaultStyle: 'unordered'
                }
            };
        }

        if (config.allowedBlocks.attaches && typeof AttachesTool !== 'undefined') {
            tools.attaches = {
                class: AttachesTool,
                config: {
                    endpoint: config.attachmentUploadUrl || '/admin/content/upload-attachment',
                    field: 'file',
                    types: '*',
                    buttonText: 'Select file to upload',
                    errorMessage: 'File upload failed'
                }
            };
        }

        // Inline tools
        if (config.allowedBlocks.marker && typeof Marker !== 'undefined') {
            tools.marker = {
                class: Marker,
                shortcut: 'CMD+SHIFT+M'
            };
        }

        if (config.allowedBlocks.inlineCode && typeof InlineCode !== 'undefined') {
            tools.inlineCode = {
                class: InlineCode,
                shortcut: 'CMD+SHIFT+C'
            };
        }

        if (config.allowedBlocks.underline && typeof Underline !== 'undefined') {
            tools.underline = {
                class: Underline,
                shortcut: 'CMD+U'
            };
        }

        return tools;
    }

    /**
     * Save editor data to hidden input
     */
    function saveData(instance) {
        if (!instance.editor || !instance.hiddenInput) return;

        instance.editor.save().then(function(outputData) {
            var blocks = outputData.blocks.map(function(block, index) {
                return {
                    id: block.id || generateBlockId(),
                    type: unmapBlockType(block.type),
                    data: transformBlockData(block.type, block.data),
                    order: index
                };
            });

            instance.hiddenInput.value = JSON.stringify({ blocks: blocks });
        }).catch(function(error) {
            console.error('[ContentEditor] Error saving data', error);
        });
    }

    /**
     * Transform block data to our format
     */
    function transformBlockData(type, data) {
        switch (type) {
            case 'header':
                return {
                    text: data.text || '',
                    level: data.level || 2
                };
            case 'paragraph':
                return {
                    text: data.text || ''
                };
            case 'list':
                return {
                    items: data.items || [],
                    ordered: data.style === 'ordered'
                };
            case 'quote':
                return {
                    text: data.text || '',
                    citation: data.caption || '',
                    citationUrl: data.alignment || ''
                };
            case 'image':
                return {
                    url: data.file ? data.file.url : (data.url || ''),
                    caption: data.caption || '',
                    alt: data.caption || '',
                    withBorder: data.withBorder || false,
                    stretched: data.stretched || false,
                    withBackground: data.withBackground || false
                };
            case 'warning':
                return {
                    title: data.title || '',
                    text: data.message || '',
                    type: 'info'
                };
            case 'delimiter':
                return {
                    style: 'solid'
                };
            default:
                return data;
        }
    }

    /**
     * Setup form submit handler for an instance
     */
    function setupFormHandler(instance) {
        var form = instance.hiddenInput.closest('form');
        if (!form) return;

        // Check if we already attached a handler to this form
        if (form._contentEditorHandled) return;
        form._contentEditorHandled = true;

        var isSubmitting = false;

        form.addEventListener('submit', function(e) {
            if (isSubmitting) return;

            // Find all editor instances in this form
            var formEditors = [];
            for (var holderId in editors) {
                var inst = editors[holderId];
                if (inst.hiddenInput.closest('form') === form) {
                    formEditors.push(inst);
                }
            }

            if (formEditors.length === 0) return;

            e.preventDefault();
            isSubmitting = true;

            // Save all editors
            var savePromises = formEditors.map(function(inst) {
                return inst.editor.save().then(function(outputData) {
                    var blocks = outputData.blocks.map(function(block, index) {
                        return {
                            id: block.id || generateBlockId(),
                            type: unmapBlockType(block.type),
                            data: transformBlockData(block.type, block.data),
                            order: index
                        };
                    });
                    inst.hiddenInput.value = JSON.stringify({ blocks: blocks });
                });
            });

            Promise.all(savePromises).then(function() {
                form.submit();
            }).catch(function(error) {
                console.error('[ContentEditor] Error saving data before submit', error);
                isSubmitting = false;
                form.submit();
            });
        });
    }

    /**
     * Get an editor instance by holder ID
     */
    function getInstance(holderId) {
        return editors[holderId] || null;
    }

    /**
     * Destroy an editor instance
     */
    function destroy(holderId) {
        var instance = editors[holderId];
        if (instance && instance.editor) {
            instance.editor.destroy();
            delete editors[holderId];
        }
    }

    /**
     * Destroy all editor instances
     */
    function destroyAll() {
        for (var holderId in editors) {
            destroy(holderId);
        }
    }

    // Public API
    var api = {
        init: init,
        getInstance: getInstance,
        destroy: destroy,
        destroyAll: destroyAll,
        // Backward compatibility
        save: function() {
            for (var holderId in editors) {
                saveData(editors[holderId]);
            }
        }
    };

    // Backward compatibility - expose editor property for single editor use
    Object.defineProperty(api, 'editor', {
        get: function() {
            var keys = Object.keys(editors);
            if (keys.length > 0) {
                return editors[keys[0]].editor;
            }
            return null;
        }
    });

    return api;
})();
