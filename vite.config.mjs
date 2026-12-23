import { createAppConfig } from '@nextcloud/vite-config'

export default createAppConfig({
	filessettings: 'src/js/filessettings.js',
	filelistplugin: 'src/js/filelistplugin.js',
	trashbinfix: 'src/js/trashbinfix.js',
	skipactions: 'src/js/skipactions.js',
	searchfavorites: 'src/js/searchfavorites.js',
	viewportmetrics: 'src/js/viewportmetrics.js',
	mimetypes: 'src/js/mimetypes.js',
	imageeditor: 'src/js/imageeditor.js',
	nmclegal: 'src/nmclegal.ts',
	nmcheader: 'src/nmcheader.ts',
	nmclogo: 'src/nmclogo.ts',
	nmcfiles: 'src/nmcfiles.ts',
}, {
	config: ({ mode }) => ({
		build: {
			sourcemap: mode === 'development',
		},
	}),
})
