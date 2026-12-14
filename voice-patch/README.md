Applies the voice office assistant (src/assistant.js, src/voice.html, test/assistant.test.mjs) on top of the LIVE hub bundle
(the one served from oxygen11.com/_vps/…/wa-hub.tgz, newer than this branch). Run by a one-shot job on the VPS:
download the live bundle, add the three files, `node voice-patch/patch.mjs` (tolerant anchors, stops on any miss),
`npm test` (stops on any failure), then upload the new bundle (the previous one kept beside it).
