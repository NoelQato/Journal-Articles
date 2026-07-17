/* global wp, jasAdminL10n */
(function () {
	'use strict';

	var l10n = (typeof jasAdminL10n !== 'undefined') ? jasAdminL10n : {
		selectPdf: 'Select PDF',
		usePdf: 'Use this PDF',
		selectImage: 'Select Secondary / Other Image',
		useImage: 'Use this image',
		noImage: 'No image'
	};

	document.addEventListener('DOMContentLoaded', function () {
		var button = document.querySelector('.jas-pdf-upload');
		var input = document.querySelector('#jas_pdf_url');

		if (button && input && typeof wp !== 'undefined' && wp.media) {
			button.addEventListener('click', function (event) {
				event.preventDefault();

				var frame = wp.media({
					title: l10n.selectPdf,
					button: { text: l10n.usePdf },
					library: { type: 'application/pdf' },
					multiple: false
				});

				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					input.value = attachment.url || '';
				});

				frame.open();
			});
		}

		var imageButton = document.querySelector('.jas-secondary-image-upload');
		var imageRemove = document.querySelector('.jas-secondary-image-remove');
		var imageInput = document.querySelector('#jas_secondary_image_id');
		var imagePreview = document.querySelector('[data-jas-secondary-image-preview]');

		if (imageButton && imageInput && imagePreview && typeof wp !== 'undefined' && wp.media) {
			imageButton.addEventListener('click', function (event) {
				event.preventDefault();

				var imageFrame = wp.media({
					title: l10n.selectImage,
					button: { text: l10n.useImage },
					library: { type: 'image' },
					multiple: false
				});

				imageFrame.on('select', function () {
					var attachment = imageFrame.state().get('selection').first().toJSON();
					var previewUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

					imageInput.value = attachment.id || '';
					imagePreview.replaceChildren();

					if (previewUrl) {
						var image = document.createElement('img');
						image.src = previewUrl;
						image.alt = '';
						imagePreview.appendChild(image);
					} else {
						var placeholder = document.createElement('span');
						placeholder.textContent = l10n.noImage;
						imagePreview.appendChild(placeholder);
					}

					if (imageRemove) {
						imageRemove.disabled = false;
					}
				});

				imageFrame.open();
			});
		}

		if (imageRemove && imageInput && imagePreview) {
			imageRemove.addEventListener('click', function (event) {
				event.preventDefault();

				imageInput.value = '';
				imagePreview.replaceChildren();

				var placeholder = document.createElement('span');
				placeholder.textContent = l10n.noImage;
				imagePreview.appendChild(placeholder);
				imageRemove.disabled = true;
			});
		}
	});
})();
