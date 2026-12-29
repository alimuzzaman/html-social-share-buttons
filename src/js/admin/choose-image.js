/* A wider picture makes a large file, and some networks then show no preview. */
var WIDEST = 1200;

export function canChooseImage() {
	return !!(window.wp && typeof window.wp.media === 'function');
}

/* Opens the media window of WordPress and passes on the address of the picture that somebody selects. */
export function chooseImage(onChoose) {
	var frame = window.wp.media({ library: { type: 'image' }, multiple: false });
	frame.on('select', function () {
		var image = frame.state().get('selection').first().toJSON();
		var large = image.sizes && image.sizes.large;
		onChoose(image.width > WIDEST && large ? large.url : image.url);
	});
	frame.open();
}
