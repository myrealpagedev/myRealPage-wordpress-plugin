default: build

setup:
	cd mrp-blocks && npm ci --ignore-scripts

clean:
	rm -f mrp-wordpress-plugin.zip
	rm -f mrp-blocks/dist/blocks.build.js

development:
	cd mrp-blocks && \
	npm start

compile:
	cd mrp-blocks && \
	npm run build

build: clean compile

package:
	git archive -o mrp-wordpress-plugin.zip -9 HEAD



test:
	php tests/AdminMessagesTest.php
	php tests/ClientIpTest.php
	php tests/RequestSourceTest.php
	php tests/SettingsViewTest.php
	node --test tests/ShortcodeMessagesTest.js
