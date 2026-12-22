declare global {
	interface Window {
		OC?: {
			requestToken?: string
			currentUser?: string
			MimeTypeList?: {
				aliases?: Record<string, string>
			}
			MimeType?: {
				getIconUrl?: (mimetype: string) => string | undefined
				[key: string]: unknown
			}
		}
		OCA?: {
			Theming?: {
				cacheBuster?: string
			}
		}
	}
}

export {}
