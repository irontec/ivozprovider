import { DropdownArrayChoices } from '@irontec/ivoz-ui';
import ErrorMessageComponent from '@irontec/ivoz-ui/components/ErrorMessageComponent';
import { MoreMenuItem } from '@irontec/ivoz-ui/components/List/Content/Shared/MoreChildEntityLinks';
import {
  StyledTable,
  StyledTableRowCustomCta,
} from '@irontec/ivoz-ui/components/List/Content/Table/ContentTable.styles';
import Modal from '@irontec/ivoz-ui/components/shared/Modal/Modal';
import {
  ActionFunctionComponent,
  ActionItemProps,
  isSingleRowAction,
  MultiSelectActionItemProps,
} from '@irontec/ivoz-ui/router/routeMapParser';
import { Autocomplete } from '@irontec/ivoz-ui/services/form/Field/Autocomplete';
import { StyledTextField } from '@irontec/ivoz-ui/services/form/Field/TextField/TextField.styles';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import CurrencyExchangeIcon from '@mui/icons-material/CurrencyExchange';
import {
  Box,
  TableBody,
  TableCell,
  TableHead,
  TableRow,
  Tooltip,
} from '@mui/material';
import { ReactElement, useState } from 'react';
import { useStoreActions } from 'store';

import Company from '../../Company/Company';
import RoutingTagSelectOptions from '../../RoutingTag/SelectOptions';
import RatingProfile from '../RatingProfile';

type SimulateCallResponseType = {
  plan: string;
  callDate: string;
  duration: number;
  patternName: string;
  connectionCharge: number;
  intervalStart: string;
  rate: number;
  ratePeriod: number;
  totalCost: number;
  currencySymbol: string;
};

const getSimulationErrorMessage = (detail: string): string | ReactElement => {
  if (detail.includes('UNAUTHORIZED_DESTINATION')) {
    return _('The active rating plan does not allow calling this destination');
  }

  if (detail.includes('RATING_PLAN_NOT_FOUND')) {
    return _('There is no active rating plan');
  }

  return detail || _('An error occurred while simulating the call');
};

const SimulateCall: ActionFunctionComponent = (
  props: MultiSelectActionItemProps | ActionItemProps
) => {
  const { rows = [], variant = 'icon' } = props as MultiSelectActionItemProps;
  const isSingleRow = isSingleRowAction(props);

  /* eslint-disable react-hooks/rules-of-hooks */
  if (isSingleRow) {
    return <span className='display-none'></span>;
  }

  const [open, setOpen] = useState(false);
  const [error, setError] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | ReactElement>('');
  const [cost, setCost] = useState<SimulateCallResponseType | undefined>();

  const [phoneNumber, setPhoneNumber] = useState('');
  const defaultDuration = 60;
  const [duration, setDuration] = useState(defaultDuration);
  const [routingTag, setRoutingTag] = useState<number | string>('');
  const [routingTagChoices, setRoutingTagChoices] =
    useState<DropdownArrayChoices>([]);

  const apiGet = useStoreActions((actions) => {
    return actions.api.get;
  });
  const apiPost = useStoreActions((actions) => {
    return actions.api.post;
  });
  /* eslint-enable react-hooks/rules-of-hooks */

  const loadClientRoutingTags = () => {
    const companyId = rows[0]?.companyId;
    if (!companyId) {
      return;
    }

    apiGet({
      path: `${Company.path}/${companyId}`,
      params: {
        _properties: ['routingTagIds'],
      },
      successCallback: async (data) => {
        const { routingTagIds } = data as { routingTagIds: Array<number> };
        if (!routingTagIds.length) {
          return;
        }

        RoutingTagSelectOptions({
          callback: (options: DropdownArrayChoices) => {
            setRoutingTagChoices(
              options.filter((option) =>
                routingTagIds.includes(option.id as number)
              )
            );
          },
        });
      },
    });
  };

  const handleClickOpen = () => {
    setOpen(true);
    loadClientRoutingTags();
  };

  const handleClose = () => {
    setOpen(false);
    setError(false);
    setErrorMsg('');
    setPhoneNumber('');
    setDuration(defaultDuration);
    setRoutingTag('');
    setRoutingTagChoices([]);
    setCost(undefined);
  };

  const handleUpdate = () => {
    setCost(undefined);

    // Every profile in the list belongs to the same client or carrier
    // and the simulation is rated with its active plan
    const [ratingProfile] = rows;
    if (!ratingProfile) {
      setError(true);
      setErrorMsg(_('There is no active rating plan'));

      return;
    }

    apiPost({
      path: `${RatingProfile.path}/${ratingProfile.id}/simulate_call`,
      values: {
        number: phoneNumber,
        duration,
        ...(routingTag && { routingTag }),
      },
      contentType: 'application/x-www-form-urlencoded',
      silenceErrors: true,
    })
      .then((response: { data: SimulateCallResponseType }) => {
        setCost(response.data);
      })
      .catch((error: { data?: { detail?: string; title?: string } }) => {
        const detail = error.data?.detail || error.data?.title || '';

        setError(true);
        setErrorMsg(getSimulationErrorMessage(detail));
      });
  };

  const customButtons = [
    {
      label: cost ? _('Close') : _('Cancel'),
      onClick: handleClose,
      variant: 'outlined' as const,
      autoFocus: false,
    },
    {
      label: _('Accept'),
      onClick: handleUpdate,
      variant: 'solid' as const,
      autoFocus: true,
      disabled: !!cost || error || !phoneNumber || !duration,
    },
  ];

  return (
    <>
      <a onClick={handleClickOpen}>
        {variant === 'text' && (
          <MoreMenuItem onClick={handleClickOpen}>
            {_('Simulate call')}
          </MoreMenuItem>
        )}
        {variant === 'icon' && (
          <Tooltip
            title={_('Simulate call')}
            placement='bottom'
            enterTouchDelay={0}
          >
            <span>
              <StyledTableRowCustomCta>
                <CurrencyExchangeIcon />
              </StyledTableRowCustomCta>
            </span>
          </Tooltip>
        )}
      </a>
      {open && (
        <Modal
          open={open}
          onClose={handleClose}
          title={
            <>
              {_('Simulate call')} {cost ? `(${phoneNumber})` : ''}
            </>
          }
          buttons={customButtons}
          keepMounted={true}
          sx={{ textAlign: 'left' }}
        >
          {!error && !cost && (
            <>
              <StyledTextField
                type='text'
                required={true}
                label={_('Phone number')}
                placeholder='+34987654321'
                value={phoneNumber}
                onChange={(event) => {
                  const { value } = event.target;
                  setPhoneNumber(value);
                }}
                hasChanged={false}
              />
              <StyledTextField
                type='number'
                required={true}
                label={_('Duration (seconds)')}
                value={duration}
                onChange={(event) => {
                  const { value } = event.target;
                  setDuration(parseInt(value, 10));
                }}
                hasChanged={false}
              />
              {routingTagChoices.length > 0 && (
                <Autocomplete
                  name='routingTag'
                  label={_('Routing Tag', { count: 1 })}
                  value={routingTag}
                  choices={routingTagChoices}
                  multiple={false}
                  required={false}
                  disabled={false}
                  hasChanged={false}
                  onChange={(event) => {
                    setRoutingTag(event.target.value ?? '');
                  }}
                  onBlur={() => {
                    return;
                  }}
                />
              )}
            </>
          )}
          {cost && (
            <Box>
              <StyledTable size='small'>
                <TableHead>
                  <TableRow>
                    <TableCell>{_('Plan')}</TableCell>
                    <TableCell>{_('Start time')}</TableCell>
                    <TableCell>{_('Duration')}</TableCell>
                    <TableCell>{_('Destination')}</TableCell>
                    <TableCell>{_('Connection fee')}</TableCell>
                    <TableCell>{_('Interval start')}</TableCell>
                    <TableCell>{_('Price')}</TableCell>
                    <TableCell>{_('Total')}</TableCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  <TableRow>
                    <TableCell>{cost.plan}</TableCell>
                    <TableCell>{cost.callDate}</TableCell>
                    <TableCell>{cost.duration}</TableCell>
                    <TableCell>{cost.patternName}</TableCell>
                    <TableCell>
                      {cost.connectionCharge} {cost.currencySymbol}
                    </TableCell>
                    <TableCell>{cost.intervalStart}</TableCell>
                    <TableCell>
                      {cost.rate > 0 && (
                        <>
                          {`${cost.rate} ${cost.currencySymbol} / ${cost.ratePeriod}`}{' '}
                          {_('Seconds')}
                        </>
                      )}
                    </TableCell>
                    <TableCell>
                      {cost.totalCost} {cost.currencySymbol}
                    </TableCell>
                  </TableRow>
                </TableBody>
              </StyledTable>
            </Box>
          )}
          {error && <ErrorMessageComponent message={errorMsg} />}
        </Modal>
      )}
    </>
  );
};

export default SimulateCall;
