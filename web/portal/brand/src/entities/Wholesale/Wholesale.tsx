import _ from '@irontec/ivoz-ui/services/translations/translate';
import WarehouseIcon from '@mui/icons-material/Warehouse';

import Company from '../Company/Company';

const Wholesale = {
  ...Company,
  icon: WarehouseIcon,
  link: '/doc/${language}/administration_portal/brand/clients/wholesale.html',
  title: _('Wholesale', { count: 2 }),
  localPath: '/wholesale',
  columns: [
    'name',
    'invoicing.nif',
    'billingMethod',
    'routingTagIds',
    'codecIds',
  ],
  defaultOrderBy: '',
};

export default Wholesale;
