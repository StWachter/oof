<?php return array (
  'manifest-version' => '1.1',
  'manifest-attributes' => 
  array (
    'license' => '# modmore Premium Extra License, v2.0.0

*Effective Date: 2025-04-10*

## 1. Definitions

- **“Software”** refers to the distributed software product provided by modmore, including any updates, enhancements, and derivative works supplied by modmore.
- **“Licensee”** means the client receiving this Software.
- **“Licensed Website”** is defined as one MODX installation identified by its primary domain.
- **“Private Distribution”** means the limited, internal use of the Software for development, staging, or as part of a skeleton website used solely for building new in-house websites.

## 2. Grant of License

modmore grants the Licensee a non-exclusive, non-transferable, proprietary license to install and use the Software only on the Licensed Website. This license is strictly limited to the primary domain of the MODX installation as specified in this Agreement.

## 3. License Restrictions

The Licensee agrees that it shall not:
- Modify, alter, or create derivative works of the Software.
- Include the Software in any distribution, public or commercial, except for Private Distribution as defined above.
- Redistribute, sublicense, or otherwise transfer the Software to any third party outside the scope of internal use for development, staging, or building new in-house websites.

## 4. Use on Behalf of Third Parties

If the Licensee is using the Software to develop websites for a Third Party, the Licensee may deploy the Software on a Licensed Website on behalf of a third party. In such cases, the Licensee remains responsible for ensuring that the Licensed Website complies with all terms of this Agreement. Should management of the Licensed Website be transferred to a third party, the Licensee is responsible for effecting a license transfer to the new responsible party. Instructions on the process to do so can be found here: https://support.modmore.com/article/140-how-can-i-move-a-license-to-a-different-account

## 5. License Verification and Key

The Software requires a valid license key to operate. modmore reserves the right to verify the license key against the Licensed Website’s primary domain through automated server-to-server communication. Any attempt to disable, bypass, or otherwise circumvent this verification may result in immediate termination of the license without refund.

## 6. Contributions and Assignment of Rights

Any suggestions, modifications, or enhancements (“Contributions”) provided by the Licensee to modmore shall be deemed non-confidential and are hereby irrevocably assigned to modmore. modmore may use, modify, or incorporate such Contributions into the Software without any obligation to the Licensee.

## 7. Support

modmore provides free email support under a fair-use policy covering normal use of currently supported versions of the Software.

For paid support, please refer to the modmore website or contact support@modmore.com for current availability, pricing, and terms.

## 8. Maintenance and Updates

modmore will provide updates for the current major release as it sees fit. Upon the release of a new major version, the previous version is deprecated, and modmore guarantees updates and support for a period of at least one year following the announcement of the new major version.

modmore reserves the right to end support for and/or discontinue the Software with a one-year notice period. modmore reserves the right to no longer issue new licenses during the notice period.

The Licensee agrees to take reasonable responsibility for keeping the Software updated with new releases and understands that support may be limited if Licensee fails to stay up-to-date.

## 9. Privacy and Data Collection

modmore minimizes data collection where possible. The Software may communicate with modmore servers for license verification and for optional data collection designed to provide insight into product usage.

For technical requirements, modmore collects data such as the domain name, MODX version, PHP version, and the site’s unique UUID. Additional information—such as details regarding the Software’s configuration—is collected only as part of the optional data collection, which can be configured and/or disabled through the Software’s configuration.

All data processed or collected is handled in accordance with modmore’s privacy policy, available at https://modmore.com/privacy/

## 10. License Revocation and Transfer

modmore may revoke, terminate, or re-issue a license when the Licensed Website changes. Such actions are subject to the limitations and procedures.

License transfers may be initiated by the Licensee via the self-serve portal on the modmore website if available, or by contacting modmore for assistance.

In the event of a license revocation or transfer, the license on the original site is considered to be terminated, and a new license goes into effect on the new site.

## 11. Warranty Disclaimer

THE SOFTWARE IS PROVIDED “AS IS” WITHOUT ANY WARRANTY OF ANY KIND, WHETHER EXPRESS OR IMPLIED, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE, AND NON-INFRINGEMENT.

## 12. Limitation of Liability

IN NO EVENT SHALL modmore BE LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, OR CONSEQUENTIAL DAMAGES ARISING OUT OF OR IN CONNECTION WITH THE USE OR PERFORMANCE OF THE SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGES.

## 13. Term and Termination

This license is effective until terminated by either party as provided herein. Upon termination, the Licensee must cease using the Software and destroy all copies in its possession immediately.

modmore reserves the right to terminate this license immediately if the Licensee breaches any term or condition herein or if the Licensee breaches modmore’s Terms of Service, available at https://modmore.com/tos/

## 14. Governing Law and Jurisdiction

This Agreement shall be governed by and construed in accordance with Dutch law. Any disputes arising out of this Agreement shall be subject to the exclusive jurisdiction of the Dutch courts.

## 15. Entire Agreement

This Agreement, together with the modmore Terms of Service (available at https://modmore.com/tos/), constitutes the entire understanding between modmore and the Licensee regarding the Software and supersedes all prior communications, proposals, or agreements, whether oral or written. Any modifications must be made in writing and signed by authorized representatives of both parties.

',
    'readme' => 'Welcome to Redactor 3.

Redactor is a powerful and user friendly rich text editor for MODX. It is based on the commercial Redactor editor built by Imperavi, enhanced with MODX-specific customisations and management.

With Redactor you get a tightly integrated editor experience. The editor integrates with the MODX media manager and media sources, allows direct linking to resources, and looks great within the manager design.

Redactor also integrates nicely with other extras. Third party extras can seamlessly enable Redactor on fields they want to use a rich text editor for. We love pairing Redactor with ContentBlocks ourselves.

For more information about the functionality offered by Redactor 3, please visit https://modmore.com/redactor/ or the documentation at https://docs.modmore.com/en/Redactor/v3.x/index.html

Standard unlimited support is included with your license purchase. If you have questions or need help, please email support@modmore.com.
',
    'changelog' => 'Redactor 3.4.3-pl
------------------
Released on 2026-03-23

- Fix pasting links with entity-like strings (such as "&center=1") getting converted to entities (such as &cent;er=1) [S62957]

Redactor 3.4.2-pl
------------------
Released on 2026-02-17

- Disable image dimensions plugin by default to preserve default behavior [S56860]
- Always clean up the manager url being prepended when copy/pasting a link. If you intentionally use links to the manager, you can disable this in Link > Clean link URLs on sync [F1950, #540, S59519]

Redactor 3.4.1-pl
------------------
Released on 2025-10-28

- Fix PHP error in French lexicon [S56623]

Redactor 3.4.0-pl
------------------
Released on 2025-10-27

- Add option to check "Open links in new tab" by default [S56534]
- Allow configuration options to use MODX tags to fill them with system settings, chunks, or snippets. Options that support parsing are denoted with a small MODX logo [#537]
- Add support for tel: links, automatically recognising phone numbers [#189]
- Add Image Dimensions option (under Media) that adds width/height input fields to the image modal for precise control [#498]
- Add Link Options plugin that lets users add nofollow/noreferrer/noopener rel attributes [#482]
- Replace fontsize plugin with a new one that allows specifying allowed font sizes [#436]
- Fix imageFloatMargin adding margins on both sides, instead of only on the side that may touch text [#527]
- Fix the policies installer for MODX3 [#544]

Redactor 3.3.0-pl
------------------
Released on 2025-04-10

- Add support for modAI. This lets you easily use the AI assistant in-context to easily edit or generate your content. To use, install and configure modAI, and then add the `modai` toolbar button to your configuration. Optionally, you can configure quick edit prompts for common improvements.
- Fix editing email links causing the first part to go missing [#526]
- Update license text to new modmore license
- Update minimum PHP version to 7.4

Redactor 3.2.1-pl
------------------
Released on 2024-06-07

- Fix issue with uploads on MODX3 with upload_translit enabled [#542]

Redactor 3.2.0-pl
------------------
Released on 2023-11-21

- Promote to stable release.

Redactor 3.2.0-rc1
------------------
Released on 2023-11-09

- Fix copy/pasting URLs getting the manager url prepended, also cleaning up any instances that may already be there on load [#540, #523, #471, #381]
- Support inserting multiple images at once (requires MODX 3.1, see modxcms/revolution#16348)
- Change http:// to https:// when inserting a link without the protocol [#541]
- Add ability to disable the fixed toolbar in the Toolbar tab of the configurator [#524]

Redactor 3.1.6-pl
------------------
Released on 2022-12-12

- Disable fixed toolbar when air mode is active to avoid conflicts [S31035]
- Fix inability to get back to visual mode after activating source mode with the air toolbar [S31035]

Redactor 3.1.5-pl
------------------
Released on 2022-11-24

- Fix using the Redactor input type for ContentBlocks while using a different (or no) editor by default [S34411]

Redactor 3.1.4-pl
------------------
Released on 2022-09-26

- Fix path placeholders not working [F2379]
- Fix some more strict type checks that would prevent functionality from working in 3.0
- Fix uploaded file url generation losing the first filename character in some edge cases [#528]

Redactor 3.1.3-pl
------------------
Released on 2022-09-19

- Fix TypeError when Redactor encounters an image without a src
- Add redactor.allow_data_uris system setting to opt-in to supporting data URIs for images
- Fix error in Redactor TV on MODX3 [#535]
- Fix template-specific configuration set not applying in MODX3 [#534]

Redactor 3.1.2-pl
------------------
Released on 2021-10-27

- Further license-related tweaks for MODX 3.0.0-alpha3

Redactor 3.1.1-pl
------------------
Released on 2021-10-27

- Allow installation on MODX 3.0.0-alpha3
- Updated Redactor.js from v3.4.8 to v3.5.2, for details: https://imperavi.com/redactor/log/

Redactor 3.1.0-pl
------------------
Released on 2021-02-09

- Adjust z-index for fullscreen Ace editor to prevent navbar issues [F2035-11]
- Fix z-index for redactor modals hiding behind MIGX and other popups after a Redactor.js update changed modal IDs [#522]
- Update divider plugin to work more reliably with improved toolbar.addButton behavior in redactor.js
- Sort button-related plugins by order in which they are used, to improve reliability of positioning [#519, S24844]
- Update Redactor.js from v3.4.5 to v3.4.8, including improved XSS protections: https://imperavi.com/redactor/log/
- Patch toolbar.addButton with fix for buttons disappearing if the button before it isn\'t yet loaded
- Add ability to customise the font family and color options available in fontfamily and fontcolor dropdowns [#509]

Redactor 3.0.2-pl
------------------
Released on 2020-10-27

- Allow installation on PHP 7.1 again
- Guard against calling MODx.loadRTE/loadRedactorConfigurationSet without an element [#22971]
- Make sure resources are marked as having changes pending when editing in the RTE [#515]
- Fix image resize handler not being visible when Redactor is used in a modal popup [#507]
- Updated Redactor.js from v3.3.3 to 3.4.5, for details: https://imperavi.com/redactor/log/

Redactor 3.0.1-pl
------------------
Released on 2020-04-06

- Fix resource-related path placeholders not working [#21971]

Redactor 3.0.0-pl
------------------
Released on 2020-02-14

- Fix error in MODX3 due to strict typing
- Update to redactor.js v3.3.3; this prevents the editor from breaking when unlisting content. [#502]
- Automatically enable the imported configuration set when upgrading from v2 [#504]
- Add the .redactor-editor content style class to the set imported from v2 [S21929]
- Support custom configuration set to use with MIGX TVs, see: https://docs.modmore.com/en/Redactor/v3.x/Usage/MIGX.html [#501]

Changelog for redactor.js v3.3.3:
- Fixed: When formatting the list, the content is removed if the editor within the list.
- Fixed: Adding rows and columns to the table is available even if the cursor is not in the table.
- Improved: XSS sanitize when inserting svg and img.
- New: Setting source.codemirrorSrc if codemirror is used as a module.

Redactor 3.0.0-rc3
------------------
Released on 2020-02-05

- Prevent installation from continuing if server requirements aren\'t met
- Fix autocomplete for links only working in the first redactor instance per page (e.g. in ContentBlocks) [#500]
- Fix CSS scoping issue for CodeMirror, causing conflict with standalone CodeMirror extension [#503]

Redactor 3.0.0-rc2
------------------
Released on 2020-01-16

- Don\'t load English translation file to avoid emptying plugin translation strings (alignment, clips) [S21859]
- Fix z-index issues with the MODX media browser, by not overriding the z-index to make it appear in front of Redactor-built modals but closing the initiating Redactor modal window instead. [S21859]
- Add support for shift+tab to outdent within lists [B31]
- Fix replaced images not being saved [B31]
- Restore fixed toolbar to normal toolbar when opening full screen mode [#492]
- Split autoparse options in the configurator to a separate tab
- Add options for resource links: limit to current context, include introtext [S21862]
- Make directory depth for the simple browser configurable
- When adding a link, the resource search will now automatically query for the selected text
- Fix link styles not working correctly with multiple classnames
- Fix image styles not preselecting current styles when it has multiple classnames

Redactor 3.0.0-rc1
------------------
Released on 2020-01-14

Welcome to Redactor 3. A refreshed and modernised take on the rich text editor.

This is a major release and paid upgrade for users of Redactor 2. Learn more in the release announcement: https://modmore.com/blog/2020/redactor-3/

Some of the highlights in Redactor 3:

- Configuration is now managed with Configuration Sets. After installation, browse to Extras > Redactor Configuration to start. On upgrade, your previous settings will be (as much as possible) migrated to the new format, including context-specific overrides
- Much simpler media manager is now included by default. You can also use the standard MODX browser, or both!
- New input type for ContentBlocks allowing you to choose a configuration set per field
- You can now choose a configuration set per template
- New `divider` button lets you visually separate toolbar buttons
- Different themes are now supported, including the new default, a Redactor 2-inspired theme, and one filled with rainbows
- New properties plugin to set IDs and classes on any block element
- Improved core editing experience with better cleanup and some long-standing issues resolved
- redactor.css setting now support a comma separated list of CSS files rather than just one
- Sanitising file names now supports transliteration
- New Image Styles option lets you define classes that can be added to an image
- Experimental support for Fred
- Redactor plugins from Imperavi, which often do not ship with a translation, can now be translated through the MODX lexicon system

Powered by Imperavi\'s redactor.js v3.3.2.
',
    'standard-set' => '<?xml version="1.0" encoding="UTF-8"?>
<data package="redactor" exported="2019-08-26@13:09:31" total="2">
	<redConfigurationSet>
		<class_key><![CDATA[redConfigurationSet]]></class_key>
		<name><![CDATA[Standard]]></name>
		<description><![CDATA[]]></description>
		<content><![CDATA[{"buttons":"format, bold, italic, underline, divider, table, link, image, file, divider, ol, ul, indent, outdent, divider, redo, undo, divider, html","buttonsTextLabeled":"0","formatting":"p, h2, h3, h4, h5, h6, blockquote, pre","formattingAdd":"","air":"0","toolbar":"1","toolbarContext":"1","lang":"en","theme":"default","minHeight":"200","maxHeight":"","maxWidth":"","animation":"1","structure":"0","counter":"0","stylesClass":"redactor-styles","direction":"ltr","cleanOnEnter":"1","cleanInlineOnEnter":"1","removeScript":"1","removeNewLines":"0","removeComments":"1","pasteClean":"1","pastePlainText":"0","pasteLinks":"1","pasteLinkTarget":"false","pasteImages":"1","pasteBlockTags":"pre, h1, h2, h3, h4, h5, h6, table, tbody, thead, tfoot, th, tr, td, ul, ol, li, blockquote, p, figure, figcaption","pasteInlineTags":"a, img, br, strong, ins, code, del, span, samp, kbd, sup, sub, mark, var, cite, small, b, u, em, i","pasteKeepStyle":"","pasteKeepClass":"","pasteKeepAttrs":"","markup":"p","enterKey":"1","breakline":"0","preClass":"false","preSpaces":"4","tabAsSpaces":"","imageFigure":"1","imageCaption":"1","imagePosition":"1","imageFloatMargin":"1em","imageEditable":"1","imageResizable":"1","dragUpload":"1","clipboardUpload":"1","baseurlsMode":"relative","imageSimpleBrowser":"1","imageSimpleBrowserSource":"1","imageSimpleBrowserPath":"\\/assets\\/","fileSimpleBrowser":"1","fileSimpleBrowserSource":"1","fileSimpleBrowserPath":"\\/assets\\/","imageMODXBrowser":"1","imageMODXBrowserSource":"1","imageMODXBrowserPath":"\\/assets\\/","fileMODXBrowser":"1","fileMODXBrowserSource":"1","fileMODXBrowserPath":"\\/assets\\/","linkTitle":"1","linkNewTab":"1","linkNofollow":"0","linkToAnchor":"0","linkSize":"30","linkValidation":"1","definedlinks":"","autoparse":"1","autoparseLinks":"1","autoparseImages":"1","autoparseVideo":"1","source":"1","sourceCodemirror":"1","showSource":"0","limiter":"","clips":"","textexpander":"","variables":"","placeholder":"false","spellcheck":"1","grammarly":"0","tabKey":"1"}]]></content>
	</redConfigurationSet>
	<redConfigurationSet>
		<class_key><![CDATA[redConfigurationSet]]></class_key>
		<name><![CDATA[Minimal]]></name>
		<description><![CDATA[]]></description>
		<content><![CDATA[{"buttons":"format, divider, bold, italic, underline, deleted, divider, link, image","buttonsTextLabeled":"0","formatting":"p, h2, h3, h4, blockquote, code","formattingAdd":"","air":"0","toolbar":"1","toolbarContext":"1","lang":"en","theme":"default","minHeight":"100","maxHeight":"","maxWidth":"","animation":"1","structure":"0","counter":"0","stylesClass":"redactor-styles","direction":"","cleanOnEnter":"1","cleanInlineOnEnter":"1","removeScript":"1","removeNewLines":"0","removeComments":"1","pasteClean":"1","pastePlainText":"0","pasteLinks":"1","pasteLinkTarget":"false","pasteImages":"1","pasteBlockTags":"h1, h2, h3, h4, h5, h6, table, tbody, thead, tfoot, th, tr, td, ul, ol, li, blockquote, pre","pasteInlineTags":"strong, b, u, em, i, code, del, span, ins, samp, kbd, sup, sub, mark, var, cite, small","pasteKeepStyle":"","pasteKeepClass":"","pasteKeepAttrs":"","markup":"p","enterKey":"1","breakline":"0","preClass":"false","preSpaces":"4","tabAsSpaces":"","imageFigure":"1","imageCaption":"1","imagePosition":"0","imageFloatMargin":"10px","imageEditable":"1","imageResizable":"1","dragUpload":"1","clipboardUpload":"1","baseurlsMode":"relative","imageSimpleBrowser":"0","imageSimpleBrowserSource":"1","imageSimpleBrowserPath":"\\/","fileSimpleBrowser":"0","fileSimpleBrowserSource":"1","fileSimpleBrowserPath":"\\/","imageMODXBrowser":"1","imageMODXBrowserSource":"1","imageMODXBrowserPath":"\\/","fileMODXBrowser":"1","fileMODXBrowserSource":"1","fileMODXBrowserPath":"\\/","linkTitle":"1","linkNewTab":"0","linkNofollow":"0","linkToAnchor":"0","linkSize":"50","linkValidation":"1","definedlinks":"","autoparse":"1","autoparseLinks":"1","autoparseImages":"1","autoparseVideo":"1","source":"1","sourceCodemirror":"1","showSource":"0","limiter":"","clips":"","textexpander":"","variables":"","placeholder":"false","spellcheck":"1","grammarly":"1","tabKey":"1"}]]></content>
	</redConfigurationSet>
</data>',
  ),
  'manifest-vehicles' => 
  array (
    0 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modNamespace',
      'guid' => '4d8920a934c0efd9816685db5d68de79',
      'native_key' => 'redactor',
      'filename' => 'modNamespace/2a228bb10dba85eada6d63dd641d0b02.vehicle',
      'namespace' => 'redactor',
    ),
    1 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOFileVehicle',
      'class' => 'xPDOFileVehicle',
      'guid' => '61f8251ddee4859ac38e57611073f16c',
      'native_key' => '61f8251ddee4859ac38e57611073f16c',
      'filename' => 'xPDOFileVehicle/a8d560e75fbeb0b620ba5be83749027e.vehicle',
    ),
    2 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOFileVehicle',
      'class' => 'xPDOFileVehicle',
      'guid' => '2209b264f8c9ac3679f4fac92085a5c5',
      'native_key' => '2209b264f8c9ac3679f4fac92085a5c5',
      'filename' => 'xPDOFileVehicle/bbfac4a7498a6bc58252710428a745ff.vehicle',
    ),
    3 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'b653172a5d54a5bb8d7f44c5fdbbb7b5',
      'native_key' => 'redactor.configuration_set',
      'filename' => 'modSystemSetting/ec4a78dd72a7d40fc990ef9210a42c7a.vehicle',
      'namespace' => 'redactor',
    ),
    4 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'bf4164c9d4927c4e69422ea2cf61f66e',
      'native_key' => 'redactor.introtext',
      'filename' => 'modSystemSetting/e4c74579971fd84ed97313fb498989a4.vehicle',
      'namespace' => 'redactor',
    ),
    5 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'ee8573a362a4a6254656dd1c7506154b',
      'native_key' => 'redactor.introtext.configuration_set',
      'filename' => 'modSystemSetting/5d65a0bc88714933433d1c55912bf41b.vehicle',
      'namespace' => 'redactor',
    ),
    6 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '32f137d157955e94fbafbfff60863244',
      'native_key' => 'redactor.css',
      'filename' => 'modSystemSetting/999bf0d4ead8f216a207e5421370f0b4.vehicle',
      'namespace' => 'redactor',
    ),
    7 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '97385e4be10b70829b26e668d5cf0ce5',
      'native_key' => 'redactor.js',
      'filename' => 'modSystemSetting/c6df0ec2a921bc2877aef10d8bed336a.vehicle',
      'namespace' => 'redactor',
    ),
    8 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '98bdbcaf12d4d1cbf8e827965c31bf4e',
      'native_key' => 'redactor.sanitizePattern',
      'filename' => 'modSystemSetting/e59621426d741852ac0db92c8b715364.vehicle',
      'namespace' => 'redactor',
    ),
    9 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '3eedb150b9c934b118f828732352b378',
      'native_key' => 'redactor.sanitizeReplace',
      'filename' => 'modSystemSetting/cb2905b8c35f80fa5bc4c4e6d5d290c4.vehicle',
      'namespace' => 'redactor',
    ),
    10 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '1dce73aeb1c2677ec05b0318391442db',
      'native_key' => 'redactor.translit',
      'filename' => 'modSystemSetting/c7a1313150c27d741f8cccd2a97ff579.vehicle',
      'namespace' => 'redactor',
    ),
    11 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '234c6c77792a09e9bf9a8de942970359',
      'native_key' => 'redactor.translit_class',
      'filename' => 'modSystemSetting/e5effd455c13fd6f6738eeaf4f3f464e.vehicle',
      'namespace' => 'redactor',
    ),
    12 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => 'ff9d3e4fd3405576f923ce6d40b7f467',
      'native_key' => 'redactor.translit_class_path',
      'filename' => 'modSystemSetting/9489ae8e936e425f5f1f3465be8c7128.vehicle',
      'namespace' => 'redactor',
    ),
    13 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modSystemSetting',
      'guid' => '45e2c160cd19d77f1a587deda8b115f5',
      'native_key' => 'redactor.allow_data_uris',
      'filename' => 'modSystemSetting/795c0f5b8d43b2739e2301409885553d.vehicle',
      'namespace' => 'redactor',
    ),
    14 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modMenu',
      'guid' => '35934c180f13470a4a00ef6fe3a7364f',
      'native_key' => 'redactor.configuration',
      'filename' => 'modMenu/48c8b99741593f53c4c084f0d06ae5da.vehicle',
      'namespace' => 'redactor',
    ),
    15 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOObjectVehicle',
      'class' => 'modAccessPolicyTemplate',
      'guid' => '8e90461b85a2cc8f7cf81d0e6a291046',
      'native_key' => NULL,
      'filename' => 'modAccessPolicyTemplate/11dc87f1eecb86c43238c5ae218f9d94.vehicle',
      'namespace' => 'redactor',
    ),
    16 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'encryptedVehicle',
      'class' => 'modPlugin',
      'guid' => 'd51e1807329298d7d1efe6ac26a32c99',
      'native_key' => NULL,
      'filename' => 'modPlugin/a220c581b0d63993fa5aea444cafe311.vehicle',
      'namespace' => 'redactor',
    ),
    17 => 
    array (
      'vehicle_package' => 'transport',
      'vehicle_class' => 'xPDOScriptVehicle',
      'class' => 'xPDOScriptVehicle',
      'guid' => '24f0a0f3e85c9b4edbd876e241b691f4',
      'native_key' => '24f0a0f3e85c9b4edbd876e241b691f4',
      'filename' => 'xPDOScriptVehicle/076b52eb7e2e7d90aa41ebbd81ff8e0d.vehicle',
      'namespace' => 'redactor',
    ),
  ),
);