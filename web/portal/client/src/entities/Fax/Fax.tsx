import defaultEntityBehavior from '@irontec/ivoz-ui/entities/DefaultEntityBehavior';
import EntityInterface from '@irontec/ivoz-ui/entities/EntityInterface';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import PrintIcon from '@mui/icons-material/Print';

import { FaxProperties, FaxPropertyList } from './FaxProperties';

const properties: FaxProperties = {
  name: {
    label: _('Name'),
  },
  email: {
    label: _('Email'),
    required: true,
  },
  sendByEmail: {
    label: _('Send by email'),
    enum: {
      '0': _('No'),
      '1': _('Yes'),
    },
    default: '0',
    visualToggle: {
      '0': {
        show: [],
        hide: ['email'],
      },
      '1': {
        show: ['email'],
        hide: [],
      },
    },
  },
  outgoingDdi: {
    label: _('Outgoing DDI'),
    null: _("Client's default"),
  },
  relUserIds: {
    label: _('Users'),
    type: 'array',
    $ref: '#/definitions/User',
    helpText: _('Selected users will find this fax in their user portal.'),
  },
};

const columns = ['name', 'outgoingDdi', 'sendByEmail', 'email'];

const fax: EntityInterface = {
  ...defaultEntityBehavior,
  icon: PrintIcon,
  link: '/doc/${language}/administration_portal/client/vpbx/faxes.html',
  iden: 'Fax',
  title: _('Fax', { count: 2 }),
  path: '/faxes',
  toStr: (row: FaxPropertyList<string>) => `${row.name}`,
  properties,
  columns,
  defaultOrderBy: '',
  acl: {
    ...defaultEntityBehavior.acl,
    iden: 'Faxes',
  },
  initialValues: {
    outgoingDdi: null,
  },
  selectOptions: async () => {
    const module = await import('./SelectOptions');

    return module.default;
  },
  foreignKeyResolver: async () => {
    const module = await import('./ForeignKeyResolver');

    return module.default;
  },
  Form: async () => {
    const module = await import('./Form');

    return module.default;
  },
};

export default fax;
