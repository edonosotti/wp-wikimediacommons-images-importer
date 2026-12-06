import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const source = readFileSync(resolve(root, 'assets/js/media-frame.js'), 'utf8');

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function createHarness(options = {}) {
    const config = {
        i18n: {
            tabTitle: 'Wikimedia Commons',
            searchPlaceholder: 'Search...',
            searchButton: 'Search',
            insertButton: 'Set featured image',
            emptyState: 'No images found.',
            errorState: 'Unable to load.',
            missingPostId: 'Save the post first.',
            settingFeatured: 'Working...',
            featuredSet: 'Done.',
            loading: 'Loading...',
            unknownAuthor: 'Unknown author',
            setFeaturedFailed: 'Could not set featured image.',
            attributionText: 'Image author: %1$s. Source: %2$s',
            commonsLabel: 'Wikimedia Commons',
        },
        ...options.config,
    };
    const elements = new Map();
    let viewDefinition;
    let frameDefinition;
    let documentPostValue = options.postId ?? '';

    function getElement(selector) {
        if (!elements.has(selector)) {
            const element = {
                content: '',
                textContent: '',
                properties: {},
                html(value) {
                    if (arguments.length === 0) {
                        return this.content;
                    }
                    this.content = value;
                    return this;
                },
                empty() {
                    this.content = '';
                    return this;
                },
                text(value) {
                    this.textContent = value;
                    return this;
                },
                prop(name, value) {
                    this.properties[name] = value;
                    return this;
                },
                removeClass() {
                    return this;
                },
                addClass() {
                    return this;
                },
                attr() {
                    return '';
                },
                val() {
                    return '';
                },
                find() {
                    return this;
                },
            };
            elements.set(selector, element);
        }
        return elements.get(selector);
    }

    function jquery(value) {
        if (value === '<div/>') {
            let text = '';
            return {
                text(value) {
                    text = value;
                    return this;
                },
                html() {
                    return escapeHtml(text);
                },
            };
        }
        return getElement(value);
    }

    function extendView(definition) {
        viewDefinition = definition;
        function WikimediaView(options = {}) {
            this.controller = options.controller;
            this.$ = jquery;
            this.$el = jquery('.wmc-images-view');
            Object.assign(this, definition);
            this.initialize();
        }
        WikimediaView.prototype = definition;
        return WikimediaView;
    }

    function OriginalSelectFrame() {}
    OriginalSelectFrame.prototype.browseRouter = function () {};
    OriginalSelectFrame.prototype.bindHandlers = function () {};
    OriginalSelectFrame.extend = function (definition) {
        frameDefinition = definition;
        return function ExtendedSelectFrame() {};
    };

    const document = {
        getElementById(id) {
            if (id === 'post_ID' && documentPostValue !== '') {
                return { value: documentPostValue };
            }
            return null;
        },
    };
    const wp = {
        media: {
            View: { extend: extendView },
            view: {
                MediaFrame: { Select: OriginalSelectFrame },
                settings: {},
            },
        },
        data: options.wpData,
    };
    const window = {
        wmcImagesConfig: config,
        console,
    };

    vm.runInNewContext(source, {
        window,
        wp,
        document,
        jQuery: jquery,
        $: jquery,
        console,
        fetch: options.fetch,
    });

    return {
        config,
        document,
        elements,
        get viewDefinition() {
            return viewDefinition;
        },
        get frameDefinition() {
            return frameDefinition;
        },
        getDocumentPostValue() {
            return documentPostValue;
        },
        jquery,
        setDocumentPostValue(value) {
            documentPostValue = value;
        },
        wp,
    };
}

test('renderGrid escapes untrusted image text and localizes the missing-author label', () => {
    const harness = createHarness();
    const instance = Object.assign(Object.create(harness.viewDefinition), {
        results: [{
            thumb_url: 'https://commons.wikimedia.org/thumb.jpg',
            title: '<script>alert(1)</script>',
            author: '',
        }],
        $: harness.jquery,
    });

    instance.renderGrid();

    const html = harness.elements.get('.wmc-images-grid').content;
    assert.match(html, /&lt;script&gt;alert\(1\)&lt;\/script&gt;/);
    assert.match(html, /Unknown author/);
    assert.doesNotMatch(html, /<script>/);
});

test('buildAttributionHtml escapes inserted author and source URL values', () => {
    const harness = createHarness({
        config: {
            i18n: {
                attributionText: 'Author %1$s — source: %2$s',
                commonsLabel: 'Commons',
            },
        },
    });
    const instance = Object.assign(Object.create(harness.viewDefinition), {
        $: harness.jquery,
    });

    const html = instance.buildAttributionHtml(
        '<img src=x onerror=alert(1)>',
        'https://commons.wikimedia.org/file.jpg" onmouseover="alert(1)'
    );

    assert.match(html, /Author &lt;img src=x onerror=alert\(1\)&gt;/);
    assert.match(html, /Commons<\/a>/);
    assert.doesNotMatch(html, /<img/);
    assert.doesNotMatch(html, /onmouseover="alert/);
});

test('getCurrentPostId prefers a valid post field and falls back to the editor store', () => {
    const harness = createHarness({
        postId: '17',
        wpData: {
            select: () => ({ getCurrentPostId: () => 29 }),
        },
    });
    const instance = Object.assign(Object.create(harness.viewDefinition), {
        $: harness.jquery,
    });

    assert.equal(instance.getCurrentPostId(), 17);
    harness.setDocumentPostValue('not-a-number');
    assert.equal(instance.getCurrentPostId(), 29);
});

test('native media toolbar button is hidden only while the Wikimedia tab is active', () => {
    const harness = createHarness();
    const activeClasses = new Set();
    const handlers = {};
    const frame = Object.assign(Object.create(harness.frameDefinition), {
        $el: {
            addClass(name) {
                activeClasses.add(name);
            },
            removeClass(name) {
                activeClasses.delete(name);
            },
        },
        content: { set() {} },
        on(eventName, callback, context) {
            handlers[eventName] = { callback, context };
        },
    });

    frame.bindHandlers();
    handlers['content:render:wikimedia'].callback.call(frame);
    assert.equal(activeClasses.has('wmc-images-active'), true);

    handlers['content:create:browse'].callback.call(frame);
    assert.equal(activeClasses.has('wmc-images-active'), false);

    handlers['content:render:wikimedia'].callback.call(frame);
    handlers['content:render:upload'].callback.call(frame);
    assert.equal(activeClasses.has('wmc-images-active'), false);
});
