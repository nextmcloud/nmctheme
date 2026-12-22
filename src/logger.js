import { getLoggerBuilder } from '@nextcloud/logger'

export default getLoggerBuilder()
	.setApp('nmctheme')
	.detectUser()
	.build()
