import AppRouteContentWrapper from '@irontec/ivoz-ui/components/AppRouteContentWrapper';
import { RouteMap } from '@irontec/ivoz-ui/router/routeMapParser';

import TerminalStatus from './TerminalStatus/TerminalStatus';
import useTerminalStatus from './TerminalStatus/useTerminalStatus';

interface AccountRouteContentProps {
  routeMap: RouteMap;
  children: JSX.Element;
}

// Fills the account slots of the shared wrapper with the user's terminal
export default function AccountRouteContent(
  props: AccountRouteContentProps
): JSX.Element {
  const status = useTerminalStatus();

  return (
    <AppRouteContentWrapper
      {...props}
      loggedIn={true}
      accountBadge={{ color: status.registered ? 'success' : 'error' }}
      accountMenuItems={<TerminalStatus status={status} />}
    />
  );
}
