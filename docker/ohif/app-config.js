try {
  localStorage.setItem('i18nextLng', 'es');
} catch (e) {}

window.config = {
  routerBasename: '/viewer',
  showStudyList: false,
  investigationalUseDialog: {
    option: 'never',
  },
  i18n: {
    lng: 'es',
  },
  customizationService: {
    'ohif.tours': {
      $set: [],
    },
  },
  whiteLabeling: {
    createLogoComponentFn: function (React) {
      return React.createElement(
        'a',
        {
          href: '/',
          title: 'PACSLine',
          style: {
            display: 'inline-flex',
            alignItems: 'center',
            textDecoration: 'none',
          },
        },
        React.createElement('img', {
          src: '/assets/images/logos/pacs_line_logo_dark.svg',
          alt: 'PACSLine',
          style: {
            height: '30px',
            width: 'auto',
            display: 'block',
          },
        })
      );
    },
  },
  extensions: [],
  modes: [],
  dataSources: [
    {
      namespace: '@ohif/extension-default.dataSourcesModule.dicomweb',
      sourceName: 'dicomweb',
      configuration: {
        friendlyName: 'PACSLine Orthanc',
        name: 'orthanc',
        wadoUriRoot: '/dicom-web',
        qidoRoot: '/dicom-web',
        wadoRoot: '/dicom-web',
        qidoSupportsIncludeField: false,
        supportsReject: false,
        imageRendering: 'wadors',
        thumbnailRendering: 'wadors',
        enableStudyLazyLoad: true,
        supportsFuzzyMatching: false,
        supportsWildcard: true,
        omitQuotationForMultipartRequest: true,
      },
    },
  ],
  defaultDataSourceName: 'dicomweb',
};
