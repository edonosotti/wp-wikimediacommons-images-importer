(function ($) {
    'use strict';

    if (typeof wp === 'undefined' || !wp.media || !wp.media.view || !window.wmcImagesConfig) {
        return;
    }

    const config = window.wmcImagesConfig;
    const originalSelectFrame = wp.media.view.MediaFrame.Select;

    const WikimediaView = wp.media.View.extend({
        className: 'wmc-images-view',

        events: {
            'click .wmc-images-search': 'onSearchClick',
            'keypress .wmc-images-query': 'onSearchKeypress',
            'click .wmc-images-result': 'onResultClick',
            'click .wmc-images-insert': 'onInsertClick'
        },

        initialize: function () {
            this.results = [];
            this.selected = null;
        },

        render: function () {
            const html = [
                '<div class="wmc-images-panel">',
                '  <div class="wmc-images-toolbar">',
                '    <input type="text" class="wmc-images-query" placeholder="' + this.escape(config.i18n.searchPlaceholder) + '" />',
                '    <button type="button" class="button button-primary wmc-images-search">' + this.escape(config.i18n.searchButton) + '</button>',
                '    <button type="button" class="button wmc-images-insert" disabled>' + this.escape(config.i18n.insertButton) + '</button>',
                '  </div>',
                '  <div class="wmc-images-status" aria-live="polite"></div>',
                '  <div class="wmc-images-grid"></div>',
                '</div>'
            ].join('');

            this.$el.html(html);
            return this;
        },

        onSearchKeypress: function (event) {
            if (event.which === 13) {
                event.preventDefault();
                this.onSearchClick();
            }
        },

        onSearchClick: function () {
            const query = this.$('.wmc-images-query').val().toString().trim();
            const searchUrl = config.restSearchUrl || config.restUrl;

            if (!query || !searchUrl) {
                return;
            }

            this.setStatus('');
            this.$('.wmc-images-grid').html('<p class="wmc-images-loading">' + this.escape(config.i18n.loading) + '</p>');
            this.$('.wmc-images-insert').prop('disabled', true);
            this.selected = null;

            fetch(searchUrl + '?q=' + encodeURIComponent(query), {
                method: 'GET',
                headers: {
                    'X-WP-Nonce': config.restNonce
                }
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error(config.i18n.errorState);
                    }

                    return response.json();
                })
                .then((payload) => {
                    this.results = Array.isArray(payload.items) ? payload.items : [];
                    this.renderGrid();
                })
                .catch(() => {
                    this.$('.wmc-images-grid').empty();
                    this.setStatus(config.i18n.errorState);
                });
        },

        renderGrid: function () {
            if (!this.results.length) {
                this.$('.wmc-images-grid').empty();
                this.setStatus(config.i18n.emptyState);
                return;
            }

            const html = this.results.map((item, index) => {
                const thumb = this.escape(item.thumb_url || item.full_url || '');
                const title = this.escape(item.title || '');
                const author = this.escape(item.author || config.i18n.unknownAuthor);

                return [
                    '<button type="button" class="wmc-images-result" data-index="' + index + '">',
                    '  <img src="' + thumb + '" alt="' + title + '" loading="lazy" />',
                    '  <span class="wmc-images-title">' + title + '</span>',
                    '  <span class="wmc-images-author">' + author + '</span>',
                    '</button>'
                ].join('');
            }).join('');

            this.$('.wmc-images-grid').html(html);
            this.setStatus('');
        },

        onResultClick: function (event) {
            const $target = $(event.currentTarget);
            const index = parseInt($target.attr('data-index'), 10);

            if (Number.isNaN(index) || !this.results[index]) {
                return;
            }

            this.selected = this.results[index];
            this.$('.wmc-images-result').removeClass('is-selected');
            $target.addClass('is-selected');
            this.$('.wmc-images-insert').prop('disabled', false);
        },

        onInsertClick: function () {
            if (!this.selected) {
                return;
            }

            const postId = this.getCurrentPostId();
            const setFeaturedUrl = config.restSetFeaturedUrl;

            if (!postId) {
                this.setStatus(config.i18n.missingPostId || config.i18n.errorState);
                return;
            }

            if (!setFeaturedUrl) {
                this.setStatus(config.i18n.errorState);
                return;
            }

            const payload = {
                post_id: postId,
                image_url: this.selected.full_url || '',
                title: this.selected.title || '',
                author: this.selected.author || '',
                source_url: this.selected.source_url || this.selected.full_url || ''
            };

            this.setStatus(config.i18n.settingFeatured || '');
            this.$('.wmc-images-insert').prop('disabled', true);

            try {
                fetch(setFeaturedUrl, {
                    method: 'POST',
                    headers: {
                        'X-WP-Nonce': config.restNonce,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                    .then((response) => response.json().then((body) => ({ ok: response.ok, body: body })))
                    .then((result) => {
                        if (!result.ok) {
                            throw new Error(config.i18n.setFeaturedFailed);
                        }

                        const attachmentId = parseInt(result.body.attachment_id, 10);
                        if (!Number.isNaN(attachmentId) && attachmentId > 0) {
                            this.applyFeaturedImageUi(attachmentId);
                        }

                        // this.applyAttributionUi(payload.author, payload.source_url);
                        this.applyAcfAttribution(payload.author, payload.source_url);

                        this.setStatus(config.i18n.featuredSet || '');

                        if (this.controller && typeof this.controller.close === 'function') {
                            this.controller.close();
                        }
                    })
                    .catch((error) => {
                        this.setStatus(config.i18n.errorState);
                        if (window.console && typeof window.console.error === 'function') {
                            window.console.error('WMC Images set featured failed:', error);
                        }
                    })
                    .finally(() => {
                        this.$('.wmc-images-insert').prop('disabled', false);
                    });
            } catch (error) {
                this.setStatus(config.i18n.errorState);
                this.$('.wmc-images-insert').prop('disabled', false);
                if (window.console && typeof window.console.error === 'function') {
                    window.console.error('WMC Images insert failed:', error);
                }
            }
        },

        getCurrentPostId: function () {
            const postField = document.getElementById('post_ID');
            if (postField && postField.value) {
                const parsed = parseInt(postField.value, 10);
                if (!Number.isNaN(parsed) && parsed > 0) {
                    return parsed;
                }
            }

            if (wp.media && wp.media.view && wp.media.view.settings && wp.media.view.settings.post && wp.media.view.settings.post.id) {
                const mediaPostId = parseInt(wp.media.view.settings.post.id, 10);
                if (!Number.isNaN(mediaPostId) && mediaPostId > 0) {
                    return mediaPostId;
                }
            }

            if (wp.data && typeof wp.data.select === 'function') {
                const editorStore = wp.data.select('core/editor');
                if (editorStore && typeof editorStore.getCurrentPostId === 'function') {
                    const editorPostId = parseInt(editorStore.getCurrentPostId(), 10);
                    if (!Number.isNaN(editorPostId) && editorPostId > 0) {
                        return editorPostId;
                    }
                }
            }

            return 0;
        },

        applyFeaturedImageUi: function (attachmentId) {
            if (wp.data && typeof wp.data.dispatch === 'function') {
                const editorDispatch = wp.data.dispatch('core/editor');
                if (editorDispatch && typeof editorDispatch.editPost === 'function') {
                    editorDispatch.editPost({ featured_media: attachmentId });
                }
            }

            if (wp.media && wp.media.featuredImage && typeof wp.media.featuredImage.set === 'function') {
                wp.media.featuredImage.set(attachmentId);
                return;
            }

            const thumbnailIdInput = document.getElementById('_thumbnail_id');
            if (thumbnailIdInput) {
                thumbnailIdInput.value = String(attachmentId);
                if (window.jQuery) {
                    window.jQuery(thumbnailIdInput).trigger('change');
                }
            }
        },

        applyAttributionUi: function (author, sourceUrl) {
            const safeAuthor = (author || '').toString().trim();
            const safeSourceUrl = (sourceUrl || '').toString().trim();

            if (!safeAuthor || !safeSourceUrl) {
                return;
            }

            const attributionHtml = this.buildAttributionHtml(safeAuthor, safeSourceUrl);

            if (wp.data && typeof wp.data.select === 'function' && typeof wp.data.dispatch === 'function') {
                const editorSelect = wp.data.select('core/editor');
                const editorDispatch = wp.data.dispatch('core/editor');

                if (editorSelect && editorDispatch && typeof editorSelect.getEditedPostAttribute === 'function' && typeof editorDispatch.editPost === 'function') {
                    const currentContent = (editorSelect.getEditedPostAttribute('content') || '').toString();
                    if (!currentContent.includes(safeSourceUrl)) {
                        const newContent = (currentContent ? currentContent.replace(/\s*$/, '') + '\n\n' : '') + attributionHtml;
                        editorDispatch.editPost({ content: newContent });
                    }
                    return;
                }
            }

            if (window.tinymce && window.tinymce.activeEditor && typeof window.tinymce.activeEditor.getContent === 'function' && typeof window.tinymce.activeEditor.setContent === 'function') {
                const currentTinyContent = window.tinymce.activeEditor.getContent() || '';
                if (!currentTinyContent.includes(safeSourceUrl)) {
                    window.tinymce.activeEditor.setContent(currentTinyContent + attributionHtml);
                }
                return;
            }

            const contentField = document.getElementById('content');
            if (contentField && typeof contentField.value === 'string' && !contentField.value.includes(safeSourceUrl)) {
                const existing = contentField.value || '';
                contentField.value = existing + (existing ? '\n\n' : '') + attributionHtml;
                if (window.jQuery) {
                    window.jQuery(contentField).trigger('change');
                }
            }
        },

        applyAcfAttribution: function (author, sourceUrl) {
          jQuery(document)
            .find("[data-name='cover_image_author_name']")
            .find("input")
            .val(author);
          jQuery(document)
            .find("[data-name='cover_image_author_url']")
            .find("input")
            .val(sourceUrl);
        },

        buildAttributionHtml: function (author, sourceUrl) {
            const sourceLink = '<a href="' + this.escapeAttr(sourceUrl) + '" target="_blank" rel="noopener noreferrer">' +
                this.escape(config.i18n.commonsLabel) + '</a>';
            const attribution = config.i18n.attributionText
                .replace('%1$s', () => this.escape(author))
                .replace('%2$s', () => sourceLink);

            return '<p class="wmc-image-attribution">' + attribution + '</p>';
        },

        setStatus: function (message) {
            this.$('.wmc-images-status').text(message || '');
        },

        escape: function (text) {
            return $('<div/>').text(text || '').html();
        },

        escapeAttr: function (text) {
            return this.escape(text).replace(/"/g, '&quot;');
        }
    });

    wp.media.view.MediaFrame.Select = originalSelectFrame.extend({
        browseRouter: function (routerView) {
            originalSelectFrame.prototype.browseRouter.apply(this, arguments);

            routerView.set({
                wikimedia: {
                    text: config.i18n.tabTitle,
                    priority: 120
                }
            });
        },

        bindHandlers: function () {
            originalSelectFrame.prototype.bindHandlers.apply(this, arguments);
            this.on('content:render:wikimedia', this.renderWikimediaContent, this);
            this.on('content:create:browse', this.clearWikimediaToolbar, this);
            this.on('content:render:upload', this.clearWikimediaToolbar, this);
        },

        renderWikimediaContent: function () {
            this.$el.addClass('wmc-images-active');
            const view = new WikimediaView({ controller: this });
            this.content.set(view);
            view.render();
        },

        clearWikimediaToolbar: function () {
            this.$el.removeClass('wmc-images-active');
        }
    });
})(jQuery);
