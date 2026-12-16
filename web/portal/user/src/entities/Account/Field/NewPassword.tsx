import {
  CustomFunctionComponentContext,
  PropertyCustomFunctionComponent,
  PropertyCustomFunctionComponentProps,
} from '@irontec/ivoz-ui/services/form/Field/CustomComponentWrapper';
import { StyledTextField } from '@irontec/ivoz-ui/services/form/Field/TextField/TextField.styles';
import _ from '@irontec/ivoz-ui/services/translations/translate';
import AutorenewIcon from '@mui/icons-material/Autorenew';
import { IconButton, InputAdornment, Tooltip } from '@mui/material';
import { useTranslation } from 'react-i18next';

const CHARS =
  'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!#$%&*+-.=?@_';
const LENGTH = 16;
const REQUIRED = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^a-zA-Z0-9]/];

function generatePassword(): string {
  const values = crypto.getRandomValues(new Uint32Array(LENGTH));
  const password = Array.from(values, (v) => CHARS[v % CHARS.length]).join('');

  const hasEveryType = REQUIRED.every((rule) => rule.test(password));

  return hasEveryType ? password : generatePassword();
}

type AccountPasswordValues = {
  pass: string;
  repeatPass: string;
};

type NewPasswordType = PropertyCustomFunctionComponent<
  PropertyCustomFunctionComponentProps<AccountPasswordValues>
>;

const NewPassword: NewPasswordType = (props): JSX.Element => {
  const { _context, _columnName, values, property, disabled, hasChanged } =
    props;
  const { changeHandler, onBlur, formik } = props;
  const columnName = _columnName as keyof AccountPasswordValues;
  const { t } = useTranslation();

  if (!formik || _context === CustomFunctionComponentContext.read) {
    return <></>;
  }

  const touched = formik.touched[columnName] as boolean;
  const error = formik.errors[columnName] as string;

  const fillWithGeneratedPassword = () => {
    const password = generatePassword();

    formik.setFieldValue(columnName, password);
    formik.setFieldValue('repeatPass', password);
  };

  return (
    <StyledTextField
      name={columnName}
      type='text'
      value={values[columnName]}
      disabled={disabled}
      label={property.label}
      required={property.required}
      onChange={changeHandler}
      onBlur={onBlur}
      error={touched && Boolean(error)}
      errorMsg={touched && error}
      helperText={property.helpText}
      hasChanged={hasChanged}
      InputProps={{
        endAdornment: !disabled && (
          <InputAdornment position='end'>
            <Tooltip title={_('Generate new secure password')}>
              <IconButton
                aria-label={t('Generate new secure password')}
                onClick={fillWithGeneratedPassword}
                edge='end'
              >
                <AutorenewIcon />
              </IconButton>
            </Tooltip>
          </InputAdornment>
        ),
      }}
    />
  );
};

export default NewPassword;
