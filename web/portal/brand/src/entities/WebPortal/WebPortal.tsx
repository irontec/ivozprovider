import { EntityValue } from '@irontec/ivoz-ui';
import defaultEntityBehavior from '@irontec/ivoz-ui/entities/DefaultEntityBehavior';
import EntityInterface from '@irontec/ivoz-ui/entities/EntityInterface';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import InsertLinkIcon from '@mui/icons-material/InsertLink';

import {
  WebPortalProperties,
  WebPortalPropertyList,
} from './WebPortalProperties';

const properties: WebPortalProperties = {
  url: {
    label: _('URL'),
    pattern: new RegExp(`^https://[^/]*$`),
    maxLength: 255,
    helpText: _(`'https://' URLs valid only (without trailing '/')`),
  },
  color: {
    label: _('Color'),
    format: 'color',
    default: '#000000',
  },
  urlType: {
    label: _('URL Type'),
    enum: {
      admin: _('Client'),
      user: _('User', { count: 1 }),
    },
  },
  name: {
    label: _('Name'),
    maxLength: 200,
    helpText: _(`Will be shown on page footer`),
  },
  logo: {
    label: _('Logo'),
    type: 'file',
  },
  company: {
    label: _('Client'),
    default: '__null__',
    required: false,
    null: _('Generic'),
  },
  productName: {
    label: _('Product Name'),
    maxLength: 64,
    helpText: _(`Will be shown in the top bar`),
  },
};

const WebPortal: EntityInterface = {
  ...defaultEntityBehavior,
  icon: InsertLinkIcon,
  link: '/doc/${language}/administration_portal/brand/settings/client_portals.html',
  iden: 'WebPortal',
  title: _('Administration Portal', { count: 2 }),
  path: '/web_portals',
  toStr: (row: WebPortalPropertyList<EntityValue>) => `${row.id}`,
  properties,
  columns: ['name', 'urlType', 'company', 'url', 'logo'],
  acl: {
    ...defaultEntityBehavior.acl,
    iden: 'WebPortals',
  },
  defaultOrderBy: '',
  selectOptions: async () => {
    const module = await import('./SelectOptions');

    return module.default;
  },
  foreignKeyResolver: async () => {
    const module = await import('./ForeignKeyResolver');

    return module.default;
  },
  foreignKeyGetter: async () => {
    const module = await import('./ForeignKeyGetter');

    return module.foreignKeyGetter;
  },
  Form: async () => {
    const module = await import('./Form');

    return module.default;
  },
};

export default WebPortal;
