(function (blocks, element, blockEditor) {
  'use strict';
  var el = element.createElement;
  var useBlockProps = blockEditor.useBlockProps;

  blocks.registerBlockType('moje-shipcutoff/timer', {
    edit: function () {
      var props = useBlockProps({
        style: {
          padding: '14px 16px',
          background: '#f8fafc',
          border: '1px solid #cbd5e1',
          borderRadius: '10px',
          fontSize: '14px'
        }
      });
      return el(
        'div',
        props,
        el('strong', null, 'Moje ShipCutoff Timer'),
        el('div', { style: { marginTop: '4px', color: '#475569', fontSize: '13px' } }, 'Live shipping cut-off countdown & estimated delivery date will render here on the storefront.')
      );
    },
    save: function () {
      return null;
    }
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor);
