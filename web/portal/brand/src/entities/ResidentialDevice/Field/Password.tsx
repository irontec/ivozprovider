import { isPropertyScalar } from '@irontec/ivoz-ui/services/api/ParsedApiSpecInterface';
import {
  CustomFunctionComponentContext,
  PropertyCustomFunctionComponent,
  PropertyCustomFunctionComponentProps,
} from '@irontec/ivoz-ui/services/form/Field/CustomComponentWrapper';
import { StyledTextField } from '@irontec/ivoz-ui/services/form/Field/TextField/TextField.styles';
import AutorenewIcon from '@mui/icons-material/Autorenew';
import { InputAdornment, Tooltip } from '@mui/material';
import { styled } from '@mui/styles';

import { ResidentialDevicePropertyList } from '../ResidentialDeviceProperties';

type ResidentialDeviceValues = ResidentialDevicePropertyList<string | number>;
type PasswordType = PropertyCustomFunctionComponent<
  PropertyCustomFunctionComponentProps<ResidentialDeviceValues>
>;

type PasswordProps =
  PropertyCustomFunctionComponentProps<ResidentialDeviceValues> & {
    generate?: () => string;
  };

interface RegeneratePasswordIconProps {
  onClick: () => void;
  label: string;
}

const RegeneratePasswordIcon = (
  props: RegeneratePasswordIconProps
): JSX.Element => {
  const { label, ...rest } = props;

  return (
    <Tooltip title={label} enterTouchDelay={0}>
      <AutorenewIcon {...rest} />
    </Tooltip>
  );
};

const StyledRegeneratePasswordIcon = styled(RegeneratePasswordIcon)(() => {
  return {
    cursor: 'pointer',
  };
});

const randomPass = (): string => {
  const alphabet = 'abcdefghijklmnopqrstuvwxyz';
  const digits = '0123456789';
  const simbols = '+*_-';

  const randomValFromString = (haystack: string, length: number): string => {
    let retVal = '';
    for (let i = 0, n = haystack.length; i < length; ++i) {
      retVal += haystack.charAt(Math.floor(Math.random() * n));
    }

    return retVal;
  };

  const shuffle = (str: string) => {
    return [...str]
      .sort(() => {
        return Math.random() - 0.5;
      })
      .join('');
  };

  let retVal = '';

  // 3 uppercase letters
  retVal += randomValFromString(alphabet.toUpperCase(), 3);
  // 3 lowercase letters
  retVal += randomValFromString(alphabet.toLowerCase(), 3);
  // 3 digits
  retVal += randomValFromString(digits, 3);
  // one character in '+*_-'
  retVal += randomValFromString(simbols, 1);

  return shuffle(retVal);
};

const CHARS =
  'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!#$%&*+-.=?@_';
const LENGTH = 16;
const REQUIRED = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^a-zA-Z0-9]/];

const strongPass = (): string => {
  const values = crypto.getRandomValues(new Uint32Array(LENGTH));
  const password = Array.from(values, (v) => CHARS[v % CHARS.length]).join('');

  const hasEveryType = REQUIRED.every((rule) => rule.test(password));

  return hasEveryType ? password : strongPass();
};

const Password = (props: PasswordProps): JSX.Element => {
  const columnName = props._columnName as keyof ResidentialDeviceValues;
  const { _context, values, disabled, property, changeHandler, formik } = props;
  const { generate = randomPass } = props;

  if (!formik || _context === CustomFunctionComponentContext.read) {
    return <>{values[columnName]}</>;
  }

  const inputProps: Record<string, string | number> = {};
  if (isPropertyScalar(property) && property.maxLength) {
    inputProps.maxLength = property.maxLength;
  }

  const passGenerator = () => {
    const pass = generate();
    const event = {
      target: {
        name: columnName,
        value: pass,
      },
    };

    formik.handleChange(event);
  };

  const InputProps = {
    endAdornment: (
      <InputAdornment position='end'>
        <StyledRegeneratePasswordIcon
          label={'Generate new secure password'}
          onClick={passGenerator}
        />
      </InputAdornment>
    ),
  };

  const hasChanged =
    formik.initialValues[columnName] !== formik.values[columnName];

  return (
    <div>
      <StyledTextField
        name={columnName}
        type='text'
        value={values[columnName]}
        disabled={disabled}
        label={property.label}
        required={property.required}
        onChange={changeHandler}
        error={
          (formik.touched[columnName] as boolean) &&
          Boolean(formik.errors[columnName])
        }
        helperText={
          (formik.touched[columnName] as boolean) &&
          (formik.errors[columnName] as string)
        }
        inputProps={inputProps}
        InputProps={InputProps}
        hasChanged={hasChanged}
      />
    </div>
  );
};

export const StrongPassword: PasswordType = (props) => (
  <Password {...props} generate={strongPass} />
);

export default Password;
