import AccountBadge from '@irontec/ivoz-ui/components/layout/TopBar/AccountBadge';
import _ from '@irontec/ivoz-ui/services/translations/translate';

import { Status } from '../../store/userStatus/status';
import { QrCode } from './QrCode';
import {
  ContainerStatus,
  StatusItem,
  StyledCompanyName,
  StyledHorizontalLine,
} from './TerminalStatus.styles';

const TerminalStatus = (props: { status: Status }): JSX.Element => {
  const { status } = props;

  return (
    <StatusItem>
      <ContainerStatus>
        {status.gsQRCode && <QrCode {...status} />}

        <p>{status.userName}</p>
        <StyledCompanyName>{status.companyName}</StyledCompanyName>
        <StyledHorizontalLine />
        <p>
          {_('Terminal Status')}:{' '}
          <AccountBadge color={status.registered ? 'success' : 'error'}>
            <span className='dot-anchor' />
          </AccountBadge>
        </p>
        <p>{status.userAgent ? status.userAgent : 'No User Agent'}</p>
        <p>{status.ipRegistered ? status.ipRegistered : 'IP Not Registered'}</p>
      </ContainerStatus>
    </StatusItem>
  );
};

export default TerminalStatus;
