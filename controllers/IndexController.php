<?php
/**
 * @copyright Roy Rosenzweig Center for History and New Media, 2007-2014
 * @license http://www.gnu.org/licenses/gpl-3.0.txt
 * @package SimpleContactForm
 */

/**
 * Controller for Contact form.
 *
 * @package SimpleContactForm
 */
class SimpleContactForm_IndexController extends Omeka_Controller_AbstractActionController
{
    public function indexAction()
    {
        $name = isset($_POST['name']) ? $_POST['name'] : '';
        $email = isset($_POST['email']) ? $_POST['email'] : '';;
        $message = isset($_POST['message']) ? $_POST['message'] : '';;

        $captchaObj = $this->_setupCaptcha();

        if ($this->getRequest()->isPost()) {
            // If the form submission is valid, then send out the email
            if ($this->_validateFormSubmission($captchaObj)) {
                $this->sendEmailNotification($_POST['email'], $_POST['name'], $_POST['message']);
                $this->_helper->redirector->goToRoute(array(), 'simple_contact_form_thankyou');
            }
        }

        // Render the HTML for the captcha itself.
        // Pass this a blank Zend_View b/c ZF forces it.
        if ($captchaObj) {
            $captcha = $captchaObj->render(new Zend_View);
        } else {
            $captcha = '';
        }

        $this->view->assign(compact('name','email','message', 'captcha'));
    }

    public function thankyouAction()
    {
    }

    protected function _validateFormSubmission($captcha = null)
    {
        $valid = true;
        $msg = $this->getRequest()->getPost('message');
        $email = $this->getRequest()->getPost('email');
        // ZF ReCaptcha ignores the 1st arg.
        if ($captcha and !$captcha->isValid('foo', $_POST)) {
            $this->_helper->flashMessenger(__('Your CAPTCHA submission was invalid, please try again.'));
            $valid = false;
        } else if (!Zend_Validate::is($email, 'EmailAddress')) {
            $this->_helper->flashMessenger(__('Please enter a valid email address.'));
            $valid = false;
        } else if (empty($msg)) {
            $this->_helper->flashMessenger(__('Please enter a message.'));
            $valid = false;
        }

        return $valid;
    }

    protected function _setupCaptcha()
    {
        return Omeka_Captcha::getCaptcha();
    }

    protected function sendEmailNotification($formEmail, $formName, $formMessage) 
    {
        //notify the admin
        //use the admin email(s) specified in the plugin configuration:
        $forwardToEmails = array_filter(array_map('trim', explode(';', get_option('simple_contact_form_forward_to_email'))), 'strlen');
        if (!empty($forwardToEmails)) {
            $mail = new Zend_Mail('UTF-8');
            $mail->setBodyText(__('%1$s <%2$s> sent the following message:', $formName, $formEmail) . "\n\n" . $formMessage);
            $mail->setFrom($formEmail, $formName);
            foreach ($forwardToEmails as $forwardToEmail) {
                $mail->addTo($forwardToEmail);
            }
            $mail->setSubject(get_option('site_title') . ' - ' . __('A User Has Contacted You'));
            $mail->send();
        }
    }
}
